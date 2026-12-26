<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $ingredients = DB::table('ingredients')->where('owner_id', $user->id)->whereNull('deleted_at')->orderBy('name')->get();
        $vendors = DB::table('vendors')->where('owner_id', $user->id)->whereNull('deleted_at')->orderBy('name')->get();
        $wastage = DB::table('wastage_logs')->where('owner_id', $user->id)->orderBy('created_at', 'desc')->take(40)->get();
        $pos = DB::table('purchase_orders')->where('owner_id', $user->id)->orderBy('created_at', 'desc')->take(30)->get();
        $lowStock = $ingredients->filter(fn ($i) => (float) $i->current_stock <= (float) $i->minimum_stock_level)->values();

        return response()->json([
            'success' => true,
            'data' => [
                'ingredients' => $ingredients,
                'lowStock' => $lowStock,
                'vendors' => $vendors,
                'purchaseOrders' => $pos,
                'wastage' => $wastage,
            ],
        ]);
    }

    public function storeIngredient(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate([
            'name' => 'required|string|max:150',
            'category' => 'nullable|string|max:60',
            'unit' => 'required|string|max:20',
            'current_stock' => 'required|numeric|min:0',
            'minimum_stock_level' => 'nullable|numeric|min:0',
            'cost_per_unit' => 'nullable|numeric|min:0',
            'storage_location' => 'nullable|string|max:80',
        ]);

        $id = (string) Str::uuid();
        DB::table('ingredients')->insert([
            'id' => $id,
            'owner_id' => $user->id,
            'name' => $v['name'],
            'category' => $v['category'] ?? 'general',
            'unit' => $v['unit'],
            'current_stock' => $v['current_stock'],
            'minimum_stock_level' => $v['minimum_stock_level'] ?? 0,
            'cost_per_unit' => $v['cost_per_unit'] ?? 0,
            'average_cost_per_unit' => $v['cost_per_unit'] ?? 0,
            'storage_location' => $v['storage_location'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => DB::table('ingredients')->where('id', $id)->first(), 'message' => 'Ingredient added.'], 201);
    }

    public function adjustStock(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate(['delta' => 'required|numeric', 'reason' => 'nullable|string|max:120']);
        $ing = DB::table('ingredients')->where('owner_id', $user->id)->where('id', $id)->first();
        if (!$ing) return response()->json(['success' => false, 'error' => ['message' => 'Ingredient not found']], 404);

        $next = max(0, (float) $ing->current_stock + (float) $v['delta']);
        DB::table('ingredients')->where('id', $id)->update(['current_stock' => $next, 'updated_at' => now()]);
        if ($next <= (float) $ing->minimum_stock_level) {
            NotificationService::create($user->id, 'low_stock', "Low Stock • {$ing->name}", "Only {$next} {$ing->unit} left (min: {$ing->minimum_stock_level}).", 'owner', null, ['ingredientId' => $id], 'high');
        }
        return response()->json(['success' => true, 'data' => ['current_stock' => $next], 'message' => 'Stock updated.']);
    }

    public function storeVendor(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate(['name' => 'required|string|max:150', 'contact_name' => 'nullable|string|max:120', 'phone' => 'nullable|string|max:50', 'email' => 'nullable|email', 'items_supplied' => 'nullable|string|max:500', 'payment_terms' => 'nullable|string|max:120']);
        $id = (string) Str::uuid();
        DB::table('vendors')->insert(array_merge($v, ['id' => $id, 'owner_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]));
        return response()->json(['success' => true, 'data' => DB::table('vendors')->where('id', $id)->first(), 'message' => 'Vendor added.'], 201);
    }

    public function recordWastage(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate([
            'ingredient_id' => 'required|uuid',
            'quantity_wasted' => 'required|numeric|min:0.001',
            'reason' => 'required|in:expired,spoiled,spillage,returned',
            'notes' => 'nullable|string|max:300',
        ]);
        $ing = DB::table('ingredients')->where('owner_id', $user->id)->where('id', $v['ingredient_id'])->first();
        if (!$ing) return response()->json(['success' => false, 'error' => ['message' => 'Ingredient not found']], 404);

        $estCost = round(((float) $v['quantity_wasted']) * ((float) $ing->cost_per_unit), 2);
        $nextStock = max(0, (float) $ing->current_stock - (float) $v['quantity_wasted']);
        DB::table('ingredients')->where('id', $ing->id)->update(['current_stock' => $nextStock, 'updated_at' => now()]);
        $id = (string) Str::uuid();
        DB::table('wastage_logs')->insert([
            'id' => $id, 'owner_id' => $user->id, 'ingredient_id' => $ing->id,
            'quantity_wasted' => $v['quantity_wasted'], 'estimated_cost' => $estCost,
            'reason' => $v['reason'], 'recorded_by' => $user->staffId ?? $user->id,
            'notes' => $v['notes'] ?? null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        AuditService::log('inventory.wastage', $user->id, 'ingredient', $ing->id, null, ['qty' => $v['quantity_wasted'], 'cost' => $estCost, 'reason' => $v['reason']], $v['notes'] ?? null, $request);
        return response()->json(['success' => true, 'data' => ['id' => $id, 'estimated_cost' => $estCost, 'current_stock' => $nextStock], 'message' => 'Wastage recorded.'], 201);
    }

    public function linkRecipe(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate([
            'menu_item_id' => 'required|uuid',
            'ingredient_id' => 'required|uuid',
            'quantity_used' => 'required|numeric|min:0.001',
            'unit' => 'required|string|max:20',
            'auto_unavailable_when_out' => 'nullable|boolean',
        ]);
        $id = (string) Str::uuid();
        DB::table('recipe_ingredients')->insert(array_merge($v, ['id' => $id, 'owner_id' => $user->id, 'auto_unavailable_when_out' => (bool) ($v['auto_unavailable_when_out'] ?? false), 'created_at' => now(), 'updated_at' => now()]));
        return response()->json(['success' => true, 'message' => 'Recipe ingredient linked.'], 201);
    }
}
