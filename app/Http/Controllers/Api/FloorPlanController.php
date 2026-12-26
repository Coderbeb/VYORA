<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FloorLayout;
use App\Models\Order;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FloorPlanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $tables = Table::where('owner_id', $user->id)->orderBy('table_number')->get();
        $layouts = FloorLayout::where('owner_id', $user->id)->orderBy('name')->get();
        return response()->json(['success' => true, 'data' => ['tables' => $tables, 'layouts' => $layouts]]);
    }

    public function savePositions(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'tables' => 'required|array',
            'tables.*.id' => 'required|uuid',
            'tables.*.position_x' => 'required|integer',
            'tables.*.position_y' => 'required|integer',
            'tables.*.zone' => 'nullable|string|max:40',
            'tables.*.shape' => 'nullable|in:square,round,rectangular,booth',
        ]);

        DB::transaction(function () use ($user, $validated) {
            foreach ($validated['tables'] as $t) {
                $table = Table::where('owner_id', $user->id)->find($t['id']);
                if ($table) {
                    $table->timestamps = false; // preserve active dining session timestamp!
                    $table->position_x = (int) $t['position_x'];
                    $table->position_y = (int) $t['position_y'];
                    if (isset($t['zone'])) $table->zone = $t['zone'];
                    if (isset($t['shape'])) $table->shape = $t['shape'];
                    $table->save();
                    $table->timestamps = true;
                }
            }
        });

        return response()->json(['success' => true, 'message' => 'Floor layout saved (active sessions preserved).']);
    }

    /**
     * Transfer active orders from one table to another without breaking guest QR codes.
     */
    public function transferTable(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'fromTableNumber' => 'required|integer|min:1',
            'toTableNumber' => 'required|integer|min:1|different:fromTableNumber',
        ]);

        $from = Table::where('owner_id', $user->id)->where('table_number', $validated['fromTableNumber'])->first();
        $to = Table::where('owner_id', $user->id)->where('table_number', $validated['toTableNumber'])->first();
        if (!$from || !$to) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Source or target table not found']], 404);
        }

        $moved = Order::where('owner_id', $user->id)
            ->where('table_number', $from->table_number)
            ->where('created_at', '>', $from->updated_at)
            ->whereNotIn('status', ['cancelled', 'pending_payment'])
            ->update(['table_number' => $to->table_number]);

        return response()->json(['success' => true, 'data' => ['movedOrders' => $moved], 'message' => "Transferred {$moved} order(s) from Table #{$from->table_number} to Table #{$to->table_number}."]);
    }
}
