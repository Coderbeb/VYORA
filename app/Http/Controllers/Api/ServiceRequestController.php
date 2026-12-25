<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Table;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TableServiceRequest;
use App\Services\SecurityService;
use App\Services\BroadcastService;
use Carbon\Carbon;

class ServiceRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $status = $request->query('status');

        $query = TableServiceRequest::where('owner_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(50);

        if ($status && $status !== 'all') {
            $statuses = array_filter(explode(',', (string) $status));
            $query->whereIn('status', $statuses);
        } else {
            $query->whereIn('status', ['pending', 'acknowledged']);
        }

        $requests = $query->get()->map(function ($sr) {
            return [
                'id' => $sr->id,
                'ownerId' => $sr->owner_id,
                'tableNumber' => $sr->table_number,
                'type' => $sr->type,
                'status' => $sr->status,
                'createdAt' => $sr->created_at?->toISOString(),
                'completedAt' => $sr->completed_at?->toISOString(),
            ];
        });

        return response()->json(['success' => true, 'data' => $requests]);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'status' => 'required|in:pending,acknowledged,completed',
        ]);

        $sr = TableServiceRequest::where('owner_id', $user->id)->where('id', $id)->first();
        if (!$sr) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Service request not found']], 404);
        }

        $sr->status = $validated['status'];
        if (!empty($user->staffId)) {
            $sr->handled_by_staff_id = $user->staffId;
        }
        if ($validated['status'] === 'completed') {
            $sr->completed_at = Carbon::now();
        }
        $sr->save();

        BroadcastService::emitToRestaurant($user->id, 'service:updated', [
            'id' => $sr->id,
            'tableNumber' => $sr->table_number,
            'type' => $sr->type,
            'status' => $sr->status,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $sr->id,
                'tableNumber' => $sr->table_number,
                'type' => $sr->type,
                'status' => $sr->status,
                'completedAt' => $sr->completed_at?->toISOString(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $ownerId = $request->input('ownerId');
        $tableNumber = (int) $request->input('tableNumber');
        $type = $request->input('type');
        $sessionToken = $request->input('sessionToken');

        if (!$ownerId || !$tableNumber || !$type) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MISSING_FIELDS', 'message' => 'ownerId, tableNumber and type are required']
            ], 400);
        }

        if (!in_array($type, ['waiter', 'water'])) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_TYPE', 'message' => 'Type must be "waiter" or "water"']
            ], 400);
        }

        $owner = \App\Models\Owner::where('id', $ownerId)->orWhere('username', $ownerId)->first();
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Restaurant not found']], 404);
        }
        $resolvedOwnerId = $owner->id;

        $table = Table::where('owner_id', $resolvedOwnerId)
            ->where('table_number', $tableNumber)
            ->where('is_active', true)
            ->first();

        if (!$table) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Table not found or inactive']], 404);
        }

        if (!SecurityService::verifySessionToken($sessionToken, $table->updated_at, $table->session_version, $table->id)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'SESSION_EXPIRED', 'message' => 'Session expired. Please scan the QR code again.']
            ], 403);
        }

        if ($type === 'water') {
            $waterCandidates = MenuItem::where('owner_id', $resolvedOwnerId)
                ->where('is_available', true)
                ->whereRaw('LOWER(name) LIKE ?', ['%water%'])
                ->get();

            $waterItem = $waterCandidates->first(function ($candidate) {
                return (bool) preg_match('/\bwater\b/i', (string) $candidate->name);
            }) ?? $waterCandidates->first();

            if (!$waterItem) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NO_WATER_ITEM', 'message' => 'No water item found in menu. Please ask the owner to add one.']
                ], 404);
            }

            $itemPrice = max(0.0, (float) $waterItem->price);

            $order = \Illuminate\Support\Facades\DB::transaction(function () use ($resolvedOwnerId, $tableNumber, $waterItem, $itemPrice) {
                $created = Order::create([
                    'owner_id' => $resolvedOwnerId,
                    'table_number' => $tableNumber,
                    'order_type' => 'dine_in',
                    'total_amount' => $itemPrice,
                    'estimated_time' => $waterItem->preparation_time,
                    'status' => 'pending',
                    'payment_method' => 'cash',
                    'payment_status' => 'pending',
                    'notes' => 'Quick water order',
                ]);

                OrderItem::create([
                    'order_id' => $created->id,
                    'menu_item_id' => $waterItem->id,
                    'menu_item_name' => $waterItem->name,
                    'quantity' => 1,
                    'price' => $itemPrice,
                ]);

                return $created;
            });

            $serviceRecord = TableServiceRequest::create([
                'owner_id' => $resolvedOwnerId,
                'table_number' => $tableNumber,
                'type' => 'water',
                'status' => 'pending',
            ]);

            BroadcastService::emitToRestaurant($resolvedOwnerId, 'service:request', [
                'id' => $serviceRecord->id,
                'tableNumber' => $tableNumber,
                'type' => $type,
                'status' => $serviceRecord->status,
                'timestamp' => Carbon::now()->toISOString(),
            ]);

            $formatted = [
                'id' => $order->id,
                'ownerId' => $order->owner_id,
                'tableNumber' => $order->table_number,
                'totalAmount' => $itemPrice,
                'estimatedTime' => $order->estimated_time,
                'status' => $order->status,
                'notes' => $order->notes,
                'createdAt' => $order->created_at->toISOString(),
                'items' => [[
                    'menuItemId' => $waterItem->id,
                    'menuItemName' => $waterItem->name,
                    'quantity' => 1,
                    'price' => $itemPrice,
                ]],
            ];

            // Skip duplicate push on quick water order because service:request already pushed above
            BroadcastService::emitToRestaurant($resolvedOwnerId, 'order:new', $formatted, true);

            return response()->json([
                'success' => true,
                'data' => ['id' => $serviceRecord->id, 'type' => $type, 'tableNumber' => $tableNumber, 'order' => $formatted],
                'message' => 'Water order placed!',
            ]);
        }

        // Persist waiter call so polling fallback and alert queue never miss it
        $serviceRecord = TableServiceRequest::create([
            'owner_id' => $resolvedOwnerId,
            'table_number' => $tableNumber,
            'type' => 'waiter',
            'status' => 'pending',
        ]);

        // Broadcast waiter alert to dashboard
        BroadcastService::emitToRestaurant($resolvedOwnerId, 'service:request', [
            'id' => $serviceRecord->id,
            'tableNumber' => $tableNumber,
            'type' => $type,
            'status' => $serviceRecord->status,
            'timestamp' => Carbon::now()->toISOString(),
        ]);

        return response()->json([
            'success' => true,
            'data' => ['id' => $serviceRecord->id, 'type' => $type, 'tableNumber' => $tableNumber],
            'message' => 'Waiter has been notified!',
        ]);
    }
}
