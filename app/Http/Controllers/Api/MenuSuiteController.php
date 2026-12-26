<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Combo;
use App\Models\ComboItem;
use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuSuiteController extends Controller
{
    public function listMenus(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $menus = Menu::where('owner_id', $user->id)->withCount('items')->orderBy('sort_order')->get();
        return response()->json(['success' => true, 'data' => $menus]);
    }

    public function storeMenu(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'menu_type' => 'nullable|in:food,beverages,services',
            'available_days' => 'nullable|array',
            'available_from' => 'nullable|string|max:10',
            'available_until' => 'nullable|string|max:10',
            'seasonal_from' => 'nullable|date',
            'seasonal_until' => 'nullable|date',
            'is_active' => 'nullable|boolean',
        ]);

        $menu = Menu::create(array_merge($validated, [
            'owner_id' => $user->id,
            'menu_type' => $validated['menu_type'] ?? 'food',
            'is_active' => $validated['is_active'] ?? true,
        ]));

        return response()->json(['success' => true, 'data' => $menu, 'message' => 'Menu created.'], 201);
    }

    public function destroyMenu(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $menu = Menu::where('owner_id', $user->id)->find($id);
        if (!$menu) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Menu not found']], 404);
        }
        $menu->delete();
        return response()->json(['success' => true, 'message' => 'Menu removed.']);
    }

    public function listCombos(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $combos = Combo::where('owner_id', $user->id)
            ->with('comboItems.menuItem:id,name,price')
            ->orderBy('created_at', 'desc')
            ->get();
        return response()->json(['success' => true, 'data' => $combos]);
    }

    public function storeCombo(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'combo_price' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|uuid',
            'items.*.quantity' => 'required|integer|min:1|max:50',
            'available_from' => 'nullable|string|max:10',
            'available_until' => 'nullable|string|max:10',
        ]);

        $combo = DB::transaction(function () use ($user, $validated) {
            $itemIds = array_column($validated['items'], 'menu_item_id');
            $dbItems = MenuItem::where('owner_id', $user->id)->whereIn('id', $itemIds)->get()->keyBy('id');
            $origPrice = 0.0;
            foreach ($validated['items'] as $ci) {
                if (isset($dbItems[$ci['menu_item_id']])) {
                    $origPrice += ((float) $dbItems[$ci['menu_item_id']]->price) * (int) $ci['quantity'];
                }
            }

            $c = Combo::create([
                'owner_id' => $user->id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'combo_price' => $validated['combo_price'],
                'original_price' => round($origPrice, 2),
                'available_from' => $validated['available_from'] ?? null,
                'available_until' => $validated['available_until'] ?? null,
                'is_active' => true,
            ]);

            foreach ($validated['items'] as $ci) {
                if (isset($dbItems[$ci['menu_item_id']])) {
                    ComboItem::create([
                        'combo_id' => $c->id,
                        'menu_item_id' => $ci['menu_item_id'],
                        'quantity' => (int) $ci['quantity'],
                    ]);
                }
            }

            return $c->load('comboItems.menuItem:id,name,price');
        });

        AuditService::log('combo.created', $user->id, 'combo', $combo->id, null, ['name' => $combo->name, 'price' => $combo->combo_price], null, $request);

        return response()->json(['success' => true, 'data' => $combo, 'message' => 'Combo created.'], 201);
    }

    public function destroyCombo(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $combo = Combo::where('owner_id', $user->id)->find($id);
        if (!$combo) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Combo not found']], 404);
        }
        $combo->delete();
        return response()->json(['success' => true, 'message' => 'Combo removed.']);
    }

    public function duplicateItem(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $item = MenuItem::where('owner_id', $user->id)->find($id);
        if (!$item) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Menu item not found']], 404);
        }

        $copy = $item->replicate();
        $copy->name = $item->name . ' (Copy)';
        $copy->total_orders = 0;
        $copy->save();

        return response()->json(['success' => true, 'data' => $copy, 'message' => 'Item duplicated.'], 201);
    }

    /**
     * Bulk import menu items from CSV file or pasted CSV text: name,price,category,is_veg,prep_time,description
     */
    public function bulkImport(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $csvContent = '';

        if ($request->hasFile('file')) {
            $request->validate(['file' => 'required|file|max:2048']);
            $csvContent = (string) file_get_contents($request->file('file')->getRealPath());
        } else {
            $csvContent = (string) $request->input('csv', '');
        }

        if (trim($csvContent) === '') {
            return response()->json(['success' => false, 'error' => ['code' => 'EMPTY_CSV', 'message' => 'No CSV data provided.']], 422);
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($csvContent));
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($user, $lines, &$created, &$skipped) {
            foreach ($lines as $idx => $line) {
                if (trim($line) === '') continue;
                $cols = str_getcsv($line);
                if ($idx === 0 && strtolower(trim($cols[0] ?? '')) === 'name') {
                    continue; // Skip header row
                }
                $name = trim($cols[0] ?? '');
                $price = isset($cols[1]) ? (float) $cols[1] : -1;
                if ($name === '' || $price < 0) {
                    $skipped++;
                    continue;
                }
                $catName = trim($cols[2] ?? '');
                $catId = null;
                if ($catName !== '') {
                    $cat = MenuCategory::firstOrCreate(
                        ['owner_id' => $user->id, 'name' => $catName],
                        ['sort_order' => 0]
                    );
                    $catId = $cat->id;
                }
                $isVegRaw = strtolower(trim($cols[3] ?? 'true'));
                $isVeg = !in_array($isVegRaw, ['0', 'false', 'no', 'non-veg', 'nonveg'], true);
                $prepTime = isset($cols[4]) && (int) $cols[4] > 0 ? (int) $cols[4] : 15;
                $desc = trim($cols[5] ?? '') ?: null;
                $station = trim($cols[6] ?? '') ?: 'main_kitchen';

                MenuItem::create([
                    'owner_id' => $user->id,
                    'category_id' => $catId,
                    'name' => $name,
                    'price' => $price,
                    'is_veg' => $isVeg,
                    'food_type' => $isVeg ? 'veg' : 'non_veg',
                    'preparation_time' => $prepTime,
                    'description' => $desc,
                    'kitchen_station' => $station,
                    'is_available' => true,
                ]);
                $created++;
            }
        });

        AuditService::log('menu.bulk_imported', $user->id, 'menu_item', null, null, ['created' => $created, 'skipped' => $skipped], null, $request);

        return response()->json([
            'success' => true,
            'data' => ['created' => $created, 'skipped' => $skipped],
            'message' => "Imported {$created} menu item(s) ({$skipped} skipped).",
        ]);
    }

    public function reorder(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'type' => 'required|in:items,categories',
            'order' => 'required|array|min:1',
        ]);

        DB::transaction(function () use ($user, $validated) {
            foreach (array_values($validated['order']) as $idx => $id) {
                if ($validated['type'] === 'categories') {
                    MenuCategory::where('owner_id', $user->id)->where('id', $id)->update(['sort_order' => $idx]);
                } else {
                    MenuItem::where('owner_id', $user->id)->where('id', $id)->update(['sort_order' => $idx]);
                }
            }
        });

        return response()->json(['success' => true, 'message' => 'Sort order updated.']);
    }
}
