<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use App\Models\MenuItem;
use App\Services\BroadcastService;
use Carbon\Carbon;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $status = $request->query('status');
        $tableNumber = $request->query('tableNumber');
        $orderType = $request->query('orderType') ?: $request->query('order_type');
        $station = trim((string) $request->query('station', ''));
        $limit = max(1, min(200, (int) ($request->query('limit') ?: 50)));

        $query = Order::where(function($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhere('hotel_id', $user->id);
            })
            // Exclude pending_payment orders from staff/KDS view (unpaid takeaway orders)
            ->where('status', '!=', 'pending_payment')
            ->with(['items.menuItem' => function ($q) {
                $q->select('id', 'name', 'image_url', 'is_veg');
            }, 'hotel'])
            ->orderBy('created_at', 'desc')
            ->take($limit);

        if ($status) {
            $query->where('status', $status);
        }

        if ($tableNumber !== null && $tableNumber !== '') {
            $query->where('table_number', (int) $tableNumber);
            if (!$orderType) {
                $query->where(function ($q) {
                    $q->where('order_type', 'dine_in')->orWhereNull('order_type');
                });
            }
        }

        if ($orderType) {
            $query->where('order_type', $orderType);
        }

        if ($station !== '' && $station !== 'all') {
            $query->whereHas('items', function ($q) use ($station) {
                $q->where('kitchen_station', $station);
            });
        }

        $orders = $query->get();

        $formatted = $orders->map(function ($order) {
            $hotelTitle = $order->hotel_name ?: ($order->hotel ? $order->hotel->restaurant_name : null);
            return [
                'id' => $order->id,
                'ownerId' => $order->owner_id,
                'tableNumber' => $order->table_number,
                'orderType' => $order->order_type ?: 'dine_in', // 'dine_in', 'room_service', 'takeaway'
                'customerName' => $order->customer_name,
                'customerPhone' => $order->customer_phone,
                'pickupToken' => $order->pickup_token,
                'paymentMethod' => $order->payment_method ?: 'cash',
                'paymentStatus' => $order->payment_status ?: 'pending',
                'pickupReadyAt' => $order->pickup_ready_at ? $order->pickup_ready_at->toISOString() : null,
                'roomNumber' => $order->room_number,
                'hotelId' => $order->hotel_id,
                'hotelName' => $hotelTitle,
                'billingType' => $order->billing_type,
                'totalAmount' => (float) $order->total_amount,
                'estimatedTime' => $order->estimated_time,
                'status' => $order->status,
                'notes' => $order->notes,
                'cancellationReason' => $order->cancellation_reason,
                'createdAt' => $order->created_at->toISOString(),
                'completedAt' => $order->completed_at ? $order->completed_at->toISOString() : null,
                'items' => $order->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'orderId' => $item->order_id,
                        'menuItemId' => $item->menu_item_id,
                        'menuItemName' => $item->menu_item_name,
                        'quantity' => $item->quantity,
                        'price' => (float) $item->price,
                        'selectedVariant' => $item->selected_variant,
                        'selectedAddons' => $item->selected_addons,
                        'notes' => $item->notes,
                        'itemStatus' => $item->item_status ?: 'pending',
                        'kitchenStation' => $item->kitchen_station ?: 'main_kitchen',
                        'spiceLevel' => $item->spice_level,
                        'isVeg' => $item->menuItem ? (bool) $item->menuItem->is_veg : true,
                        'menuItem' => $item->menuItem ? [
                            'name' => $item->menuItem->name,
                            'imageUrl' => $item->menuItem->image_url,
                            'isVeg' => (bool) $item->menuItem->is_veg,
                        ] : null,
                    ];
                }),
            ];
        });

        return response()->json(['success' => true, 'data' => $formatted]);
    }

    public function show(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $order = Order::where('id', $id)
            ->where(function($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhere('hotel_id', $user->id);
            })
            ->with(['items.menuItem' => function ($q) {
                $q->select('id', 'name', 'image_url', 'is_veg');
            }, 'hotel'])
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Order not found']], 404);
        }

        $hotelTitle = $order->hotel_name ?: ($order->hotel ? $order->hotel->restaurant_name : null);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $order->id,
                'ownerId' => $order->owner_id,
                'tableNumber' => $order->table_number,
                'orderType' => $order->order_type ?: 'dine_in',
                'customerName' => $order->customer_name,
                'customerPhone' => $order->customer_phone,
                'pickupToken' => $order->pickup_token,
                'paymentMethod' => $order->payment_method ?: 'cash',
                'paymentStatus' => $order->payment_status ?: 'pending',
                'pickupReadyAt' => $order->pickup_ready_at ? $order->pickup_ready_at->toISOString() : null,
                'roomNumber' => $order->room_number,
                'hotelId' => $order->hotel_id,
                'hotelName' => $hotelTitle,
                'billingType' => $order->billing_type,
                'totalAmount' => (float) $order->total_amount,
                'estimatedTime' => $order->estimated_time,
                'status' => $order->status,
                'notes' => $order->notes,
                'cancellationReason' => $order->cancellation_reason,
                'createdAt' => $order->created_at->toISOString(),
                'completedAt' => $order->completed_at ? $order->completed_at->toISOString() : null,
                'items' => $order->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'orderId' => $item->order_id,
                        'menuItemId' => $item->menu_item_id,
                        'menuItemName' => $item->menu_item_name,
                        'quantity' => $item->quantity,
                        'price' => (float) $item->price,
                        'selectedVariant' => $item->selected_variant,
                        'selectedAddons' => $item->selected_addons,
                        'notes' => $item->notes,
                        'itemStatus' => $item->item_status ?: 'pending',
                        'kitchenStation' => $item->kitchen_station ?: 'main_kitchen',
                        'spiceLevel' => $item->spice_level,
                        'isVeg' => $item->menuItem ? (bool) $item->menuItem->is_veg : true,
                    ];
                }),
            ]
        ]);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $request->validate([
            'status' => 'required|string|in:pending,confirmed,preparing,ready,delivered,completed,cancelled',
            'cancellationReason' => 'nullable|string|max:500',
            'estimatedTime' => 'nullable|integer|min:1|max:300',
            'priority' => 'nullable|in:normal,rush,vip,scheduled,refire',
            'managerOverride' => 'nullable|boolean',
        ]);

        $order = Order::where('id', $id)
            ->where(function($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhere('hotel_id', $user->id);
            })
            ->with('items')
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Order not found']], 404);
        }

        // Prevent a hotel from altering an external partner restaurant's kitchen order state
        if ($order->owner_id !== $user->id && $order->billing_type === 'direct_restaurant') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'Only the fulfilling partner restaurant can update kitchen order state.']
            ], 403);
        }

        if ($order->status === 'pending_payment') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'UNPAID_ORDER', 'message' => 'Cannot process an order before online payment verification succeeds.']
            ], 409);
        }

        $newStatus = $request->input('status');
        $isManagerOrOwner = empty($user->isStaff) || strtoupper((string) ($user->role ?? '')) === 'MANAGER';
        $override = $isManagerOrOwner && filter_var($request->input('managerOverride', false), FILTER_VALIDATE_BOOLEAN);

        $allowedTransitions = [
            'pending' => ['pending', 'confirmed', 'preparing', 'ready', 'delivered', 'completed', 'cancelled'],
            'confirmed' => ['confirmed', 'preparing', 'ready', 'delivered', 'completed', 'cancelled'],
            'preparing' => ['preparing', 'ready', 'delivered', 'completed', 'cancelled'],
            'ready' => ['ready', 'delivered', 'completed', 'cancelled'],
            'delivered' => ['delivered', 'completed'],
            'completed' => ['completed'],
            'cancelled' => ['cancelled'],
        ];
        $allowedNext = $allowedTransitions[$order->status] ?? ['pending', 'preparing', 'ready', 'completed', 'cancelled'];
        if (!$override && !in_array($newStatus, $allowedNext, true)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_TRANSITION', 'message' => "Cannot transition order from '{$order->status}' to '{$newStatus}'."]
            ], 422);
        }

        $order->status = $newStatus;
        if ($request->has('estimatedTime')) {
            $order->estimated_time = (int) $request->input('estimatedTime');
        }
        if ($request->has('priority')) {
            $order->priority = $request->input('priority');
        }

        if ($newStatus === 'confirmed' && !$order->confirmed_at) {
            $order->confirmed_at = Carbon::now();
        }
        if ($newStatus === 'preparing' && !$order->preparing_at) {
            $order->preparing_at = Carbon::now();
        }
        if ($newStatus === 'ready') {
            $order->ready_at = $order->ready_at ?: Carbon::now();
            if ($order->order_type === 'takeaway' && !$order->pickup_ready_at) {
                $order->pickup_ready_at = Carbon::now();
            }
        }
        if ($newStatus === 'delivered' && !$order->delivered_at) {
            $order->delivered_at = Carbon::now();
        }

        if ($newStatus === 'completed') {
            $order->completed_at = Carbon::now();
        } elseif ($newStatus === 'cancelled') {
            $order->cancelled_at = Carbon::now();
            $order->cancelled_by = empty($user->isStaff) ? 'owner' : 'staff';
            $order->cancellation_reason = $request->input('cancellationReason') ?: 'Cancelled by staff';
            \App\Services\AuditService::log(
                'order.cancelled',
                $order->owner_id,
                'order',
                $order->id,
                ['status' => $order->getOriginal('status')],
                ['status' => 'cancelled', 'override' => $override],
                $order->cancellation_reason,
                $request
            );
        }

        $order->save();

        // Broadcast real-time update to Restaurant
        BroadcastService::emitToRestaurant($order->owner_id, 'order:updated', [
            'id' => $order->id,
            'tableNumber' => $order->table_number,
            'roomNumber' => $order->room_number,
            'orderType' => $order->order_type,
            'pickupToken' => $order->pickup_token,
            'customerName' => $order->customer_name,
            'status' => $order->status,
            'pickupReadyAt' => $order->pickup_ready_at ? $order->pickup_ready_at->toISOString() : null,
        ]);

        // If from a partner hotel, also broadcast update to Hotel's dashboard!
        if ($order->hotel_id && $order->hotel_id !== $order->owner_id) {
            BroadcastService::emitToRestaurant($order->hotel_id, 'order:updated', [
                'id' => $order->id,
                'roomNumber' => $order->room_number,
                'orderType' => $order->order_type,
                'status' => $order->status,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $order->id,
                'status' => $order->status,
                'estimatedTime' => $order->estimated_time,
                'priority' => $order->priority,
                'completedAt' => $order->completed_at ? $order->completed_at->toISOString() : null,
                'cancellationReason' => $order->cancellation_reason,
            ]
        ]);
    }

    /**
     * PUT /api/orders/{id}/items/{itemId}
     * Item-level KDS status update / partial cancel.
     */
    public function updateItemStatus(Request $request, string $id, string $itemId)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'itemStatus' => 'required|in:pending,preparing,ready,delivered,cancelled',
            'reason' => 'nullable|string|max:255',
        ]);

        $order = Order::where('owner_id', $user->id)->find($id);
        if (!$order) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Order not found']], 404);
        }
        $item = OrderItem::where('order_id', $order->id)->find($itemId);
        if (!$item) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Order item not found']], 404);
        }

        $item->item_status = $validated['itemStatus'];
        if ($validated['itemStatus'] === 'cancelled') {
            $item->cancelled_reason = $validated['reason'] ?? 'Cancelled by kitchen/staff';
        }
        $item->save();

        BroadcastService::emitToRestaurant($order->owner_id, 'order:updated', [
            'id' => $order->id,
            'itemId' => $item->id,
            'itemStatus' => $item->item_status,
            'status' => $order->status,
        ]);

        return response()->json(['success' => true, 'data' => $item]);
    }

    /**
     * POST /api/orders/manual
     * Staff/Waiter places an order on behalf of a guest (verbal ordering).
     */
    public function storeManual(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'tableNumber' => 'nullable|integer|min:0',
            'orderType' => 'nullable|in:dine_in,takeaway,room_service',
            'priority' => 'nullable|in:normal,rush,vip,scheduled,refire',
            'customerName' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.menuItemId' => 'required|uuid',
            'items.*.quantity' => 'required|integer|min:1|max:50',
            'items.*.notes' => 'nullable|string|max:255',
        ]);

        $itemIds = array_column($validated['items'], 'menuItemId');
        $dbItems = MenuItem::where('owner_id', $user->id)->whereIn('id', $itemIds)->get()->keyBy('id');
        if ($dbItems->isEmpty()) {
            return response()->json(['success' => false, 'error' => ['code' => 'INVALID_ITEMS', 'message' => 'No valid menu items found.']], 422);
        }

        $total = 0.0;
        $maxPrep = 15;
        $order = Order::create([
            'owner_id' => $user->id,
            'table_number' => (int) ($validated['tableNumber'] ?? 0),
            'order_type' => $validated['orderType'] ?? 'dine_in',
            'priority' => $validated['priority'] ?? 'normal',
            'customer_name' => $validated['customerName'] ?? null,
            'total_amount' => 0,
            'estimated_time' => 15,
            'status' => 'pending',
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        foreach ($validated['items'] as $li) {
            $dbItem = $dbItems->get($li['menuItemId']);
            if (!$dbItem) continue;
            $qty = (int) $li['quantity'];
            $price = (float) $dbItem->price;
            $total += $price * $qty;
            $maxPrep = max($maxPrep, (int) ($dbItem->preparation_time ?? 15));
            OrderItem::create([
                'order_id' => $order->id,
                'menu_item_id' => $dbItem->id,
                'menu_item_name' => $dbItem->name,
                'quantity' => $qty,
                'price' => $price,
                'notes' => $li['notes'] ?? null,
                'kitchen_station' => $dbItem->kitchen_station ?: 'main_kitchen',
                'item_status' => 'pending',
            ]);
        }

        $order->total_amount = round($total, 2);
        $order->estimated_time = $maxPrep;
        $order->save();

        $order->load('items');
        BroadcastService::emitToRestaurant($user->id, 'order:new', [
            'id' => $order->id,
            'tableNumber' => $order->table_number,
            'orderType' => $order->order_type,
            'priority' => $order->priority,
            'totalAmount' => (float) $order->total_amount,
            'status' => $order->status,
            'items' => $order->items->toArray(),
        ]);

        return response()->json(['success' => true, 'data' => $order, 'message' => 'Manual order dispatched to kitchen.'], 201);
    }
}
