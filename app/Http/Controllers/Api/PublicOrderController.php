<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Owner;
use App\Models\Table;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\MenuItem;
use App\Services\SecurityService;
use App\Services\BroadcastService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

class PublicOrderController extends Controller
{
    public function index(Request $request)
    {
        $ownerId = $request->query('ownerId');
        $tableNumber = (int) $request->query('tableNumber');
        $sessionToken = $request->query('sessionToken');

        if (!$ownerId || !$tableNumber || !$sessionToken) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MISSING_FIELDS', 'message' => 'ownerId, tableNumber and sessionToken are required']
            ], 400);
        }

        $owner = Owner::where('id', $ownerId)->orWhere('username', $ownerId)->first();
        $resolvedOwnerId = $owner ? $owner->id : $ownerId;

        $table = Table::where('owner_id', $resolvedOwnerId)
            ->where('table_number', $tableNumber)
            ->where('is_active', true)
            ->first();

        if (!$table) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Table not found or inactive']], 404);
        }

        if (!SecurityService::verifySessionToken($sessionToken, $table->updated_at, $table->session_version, $table->id)) {
            return response()->json(['success' => false, 'error' => ['code' => 'SESSION_EXPIRED', 'message' => 'Dining session has expired.']], 403);
        }

        $guestToken = substr(trim((string) $request->query('guestToken', '')), 0, 80);

        $hasGuestTokenCol = Schema::hasColumn('orders', 'guest_token');

        $ordersQuery = Order::where('owner_id', $resolvedOwnerId)
            ->where('table_number', $tableNumber)
            ->where(function ($q) {
                $q->where('order_type', 'dine_in')
                  ->orWhereNull('order_type');
            })
            ->where('status', '!=', 'pending_payment')
            ->where('created_at', '>', $table->updated_at)
            ->with('items')
            ->orderBy('created_at', 'asc');

        if ($hasGuestTokenCol && $guestToken !== '') {
            $ordersQuery->where('guest_token', $guestToken);
        }

        $orders = $ordersQuery->get();

        $formatted = $orders->map(function ($order) {
            return [
                'id' => $order->id,
                'status' => $order->status,
                'totalAmount' => (float) $order->total_amount,
                'estimatedTime' => $order->estimated_time,
                'tableNumber' => $order->table_number,
                'createdAt' => $order->created_at->toISOString(),
                'cancellationReason' => $order->cancellation_reason,
                'items' => $order->items->map(function ($item) {
                    return [
                        'menuItemName' => $item->menu_item_name,
                        'quantity' => $item->quantity,
                        'price' => (float) $item->price,
                        'selectedVariant' => $item->selected_variant,
                        'selectedAddons' => $item->selected_addons,
                        'notes' => $item->notes,
                    ];
                }),
            ];
        });

        return response()->json(['success' => true, 'data' => $formatted]);
    }

    public function store(Request $request)
    {
        try {
            $ownerId = $request->input('ownerId');
            $tableNumber = (int) $request->input('tableNumber');
            $items = $request->input('items');
            $sessionToken = $request->input('sessionToken');
            $notes = $request->input('notes');

            if (!$ownerId || !$tableNumber || !is_array($items) || count($items) === 0) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'MISSING_FIELDS', 'message' => 'ownerId, tableNumber and items are required']
                ], 400);
            }

            // Support lookup by either owner UUID or username (e.g. spicehub)
            $owner = Owner::where('id', $ownerId)->orWhere('username', $ownerId)->first();
            if (!$owner) {
                return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Restaurant venue not found']], 404);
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
                    'error' => ['code' => 'SESSION_EXPIRED', 'message' => 'Access Denied: Session expired or invalid. Please scan the QR code on your table to place orders.']
                ], 403);
            }

            $menuItemIds = array_values(array_filter(array_column($items, 'menuItemId'), fn ($id) => is_string($id) && $id !== ''));
            if (count($menuItemIds) === 0) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_ITEMS', 'message' => 'Valid menu items are required']
                ], 400);
            }
            $menuItems = MenuItem::whereIn('id', $menuItemIds)
                ->where('owner_id', $resolvedOwnerId)
                ->where('is_available', true)
                ->get()
                ->keyBy('id');

            if ($menuItems->count() !== count(array_unique($menuItemIds))) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_ITEMS', 'message' => 'One or more items are unavailable']
                ], 400);
            }

            $totalAmount = 0.0;
            $maxPrepTime = 0;
            $orderItemsData = [];

            foreach ($items as $itemData) {
                if (!is_array($itemData) || empty($itemData['menuItemId'])) {
                    continue;
                }
                $menuItem = $menuItems->get($itemData['menuItemId']);
                if (!$menuItem) continue;

                $qty = max(1, min(100, (int) ($itemData['quantity'] ?? 1)));
                $basePrice = max(0.0, (float) $menuItem->price);

                $verifiedModifiers = SecurityService::resolveVerifiedItemModifiers(
                    is_array($menuItem->modifiers) ? $menuItem->modifiers : null,
                    $itemData['selectedVariant'] ?? null,
                    $itemData['selectedAddons'] ?? null
                );

                $selectedVariant = $verifiedModifiers['variant_name'];
                $selectedAddons = $verifiedModifiers['addons'];
                $itemNotes = trim((string) ($itemData['notes'] ?? '')) ?: null;
                $unitPrice = max(0.0, $basePrice + $verifiedModifiers['extra']);
                $totalAmount += $unitPrice * $qty;
                $maxPrepTime = max($maxPrepTime, (int) $menuItem->preparation_time);

                $orderItemsData[] = [
                    'menu_item_id' => $menuItem->id,
                    'menu_item_name' => $menuItem->name,
                    'quantity' => $qty,
                    'price' => $unitPrice,
                    'selected_variant' => $selectedVariant,
                    'selected_addons' => count($selectedAddons) > 0 ? $selectedAddons : null,
                    'notes' => $itemNotes,
                ];
            }

            // Pre-check database schema column existence to prevent 500 errors if migrations are in-flight
            $hasVariantCol = Schema::hasColumn('order_items', 'selected_variant');
            $hasAddonsCol = Schema::hasColumn('order_items', 'selected_addons');
            $hasNotesCol = Schema::hasColumn('order_items', 'notes');

            $paymentMethod = $request->input('paymentMethod', 'cash'); // 'cash' or 'razorpay'
            $isOnlinePayment = ($paymentMethod === 'razorpay');

            // If online payment requested, verify restaurant has its own Razorpay configured and amount >= ₹1
            if ($isOnlinePayment && (empty($owner->razorpay_key_id) || empty($owner->razorpay_key_secret))) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'GATEWAY_UNAVAILABLE', 'message' => 'Online payment is currently unavailable for this table. Please choose Pay Cash.']
                ], 400);
            }
            if ($isOnlinePayment && (int) round($totalAmount * 100) < 100) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_AMOUNT', 'message' => 'Online Razorpay payment requires a minimum order total of ₹1.00.']
                ], 422);
            }

            $hasGuestTokenCol = Schema::hasColumn('orders', 'guest_token');
            $guestToken = substr(trim((string) $request->input('guestToken', '')), 0, 80);

            $order = DB::transaction(function () use ($resolvedOwnerId, $tableNumber, $guestToken, $hasGuestTokenCol, $totalAmount, $maxPrepTime, $notes, $orderItemsData, $hasVariantCol, $hasAddonsCol, $hasNotesCol, $isOnlinePayment) {
                $orderPayload = [
                    'owner_id' => $resolvedOwnerId,
                    'table_number' => $tableNumber,
                    'order_type' => 'dine_in',
                    'total_amount' => $totalAmount,
                    'estimated_time' => $maxPrepTime,
                    'status' => $isOnlinePayment ? 'pending_payment' : 'pending',
                    'payment_method' => $isOnlinePayment ? 'razorpay' : 'cash',
                    'payment_status' => 'pending',
                    'notes' => trim($notes ?? '') ?: null,
                ];
                if ($hasGuestTokenCol && $guestToken !== '') {
                    $orderPayload['guest_token'] = $guestToken;
                }
                $createdOrder = Order::create($orderPayload);

                foreach ($orderItemsData as $itemData) {
                    $itemPayload = [
                        'order_id' => $createdOrder->id,
                        'menu_item_id' => $itemData['menu_item_id'],
                        'menu_item_name' => $itemData['menu_item_name'],
                        'quantity' => $itemData['quantity'],
                        'price' => $itemData['price'],
                    ];
                    if ($hasVariantCol) {
                        $itemPayload['selected_variant'] = $itemData['selected_variant'];
                    }
                    if ($hasAddonsCol) {
                        $itemPayload['selected_addons'] = $itemData['selected_addons'];
                    }
                    if ($hasNotesCol) {
                        $itemPayload['notes'] = $itemData['notes'];
                    }
                    OrderItem::create($itemPayload);
                }

                return $createdOrder->load('items');
            });

            // If Online Payment: Create Razorpay Order using Restaurant's OWN keys
            if ($isOnlinePayment) {
                $amountInPaise = (int) round($totalAmount * 100);
                $receipt = 'din_' . substr(str_replace('-', '', $order->id), 0, 16);

                $rzpPayload = [
                    'amount' => $amountInPaise,
                    'currency' => 'INR',
                    'receipt' => $receipt,
                    'notes' => [
                        'order_id' => $order->id,
                        'table_number' => $tableNumber,
                        'restaurant' => $owner->restaurant_name,
                        'type' => 'dine_in',
                    ],
                ];

                $ch = curl_init('https://api.razorpay.com/v1/orders');
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_USERPWD => $owner->razorpay_key_id . ':' . $owner->razorpay_key_secret,
                    CURLOPT_POSTFIELDS => json_encode($rzpPayload),
                    CURLOPT_TIMEOUT => 25,
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                $rzpOrder = is_string($response) ? json_decode($response, true) : null;

                if ($curlError || $httpCode !== 200 || empty($rzpOrder['id'])) {
                    $errorDesc = $curlError ?: ($rzpOrder['error']['description'] ?? 'Razorpay order creation failed');
                    $order->payment_status = 'failed';
                    $order->status = 'cancelled';
                    $order->cancellation_reason = 'Gateway initialization failed';
                    $order->save();
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'PAYMENT_SETUP_FAILED', 'message' => 'Failed to initialize online payment: ' . $errorDesc]
                    ], $curlError ? 502 : 400);
                }

                $order->razorpay_order_id = $rzpOrder['id'];
                $order->save();

                return response()->json([
                    'success' => true,
                    'data' => [
                        'requiresPayment' => true,
                        'orderId' => $order->id,
                        'razorpayOrderId' => $rzpOrder['id'],
                        'razorpayKeyId' => $owner->razorpay_key_id,
                        'amount' => $amountInPaise,
                        'currency' => 'INR',
                        'restaurantName' => $owner->restaurant_name,
                        'tableNumber' => $tableNumber,
                    ]
                ], 201);
            }

            // Cash Payment: Immediately alert kitchen
            $formatted = [
                'id' => $order->id,
                'ownerId' => $order->owner_id,
                'tableNumber' => $order->table_number,
                'orderType' => 'dine_in',
                'paymentMethod' => 'cash',
                'paymentStatus' => 'pending',
                'totalAmount' => (float) $order->total_amount,
                'estimatedTime' => $order->estimated_time,
                'status' => $order->status,
                'notes' => $order->notes,
                'cancellationReason' => $order->cancellation_reason,
                'createdAt' => $order->created_at->toISOString(),
                'items' => $order->items->map(function ($i) {
                    return [
                        'id' => $i->id,
                        'menuItemId' => $i->menu_item_id,
                        'menuItemName' => $i->menu_item_name,
                        'quantity' => $i->quantity,
                        'price' => (float) $i->price,
                        'selectedVariant' => $i->selected_variant,
                        'selectedAddons' => $i->selected_addons,
                        'notes' => $i->notes,
                    ];
                }),
            ];

            BroadcastService::emitToRestaurant($resolvedOwnerId, 'order:new', $formatted);

            return response()->json(['success' => true, 'data' => $formatted], 201);
        } catch (\Throwable $e) {
            Log::error('Public order placement failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ORDER_CREATION_FAILED',
                    'message' => 'Failed to place order. Please try again.'
                ]
            ], 500);
        }
    }

    /**
     * POST /api/public/orders/verify-payment
     * Verifies payment for dine-in orders placed via Razorpay, then dispatches to kitchen.
     */
    public function verifyPayment(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|uuid|exists:orders,id',
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        return DB::transaction(function () use ($validated) {
            $order = Order::with('items')->lockForUpdate()->find($validated['order_id']);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NOT_FOUND', 'message' => 'Order not found']
                ], 404);
            }

            if ($order->payment_status === 'paid' || $order->status !== 'pending_payment') {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'ORDER_ALREADY_FINALIZED', 'message' => 'This order payment has already been processed or cancelled.']
                ], 409);
            }

            if (empty($order->razorpay_order_id) || !hash_equals((string) $order->razorpay_order_id, (string) $validated['razorpay_order_id'])) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'ORDER_MISMATCH', 'message' => 'Razorpay order ID does not match this order.']
                ], 400);
            }

            $replayExists = Order::where('razorpay_payment_id', $validated['razorpay_payment_id'])
                ->where('id', '!=', $order->id)
                ->exists();
            if ($replayExists) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'REPLAY_DETECTED', 'message' => 'This payment ID has already been linked to another order.']
                ], 409);
            }

            $owner = Owner::find($order->owner_id);
            if (!$owner || empty($owner->razorpay_key_secret)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'CONFIG_ERROR', 'message' => 'Restaurant payment settings not configured']
                ], 500);
            }

            $expectedSignature = hash_hmac(
                'sha256',
                $validated['razorpay_order_id'] . '|' . $validated['razorpay_payment_id'],
                $owner->razorpay_key_secret
            );

            if (!hash_equals($expectedSignature, $validated['razorpay_signature'])) {
                Log::warning('Dine-in payment signature mismatch', [
                    'order_id' => $order->id,
                    'owner_id' => $order->owner_id,
                    'razorpay_order_id' => $validated['razorpay_order_id'],
                ]);

                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_SIGNATURE', 'message' => 'Payment verification failed.']
                ], 400);
            }

            $order->status = 'pending';
            $order->payment_status = 'paid';
            $order->payment_method = 'razorpay';
            $order->razorpay_order_id = $validated['razorpay_order_id'];
            $order->razorpay_payment_id = $validated['razorpay_payment_id'];
            $order->save();

            $formatted = [
                'id' => $order->id,
                'ownerId' => $order->owner_id,
                'tableNumber' => $order->table_number,
                'orderType' => 'dine_in',
                'paymentMethod' => 'razorpay',
                'paymentStatus' => 'paid',
                'totalAmount' => (float) $order->total_amount,
                'estimatedTime' => $order->estimated_time,
                'status' => $order->status,
                'notes' => $order->notes,
                'createdAt' => $order->created_at->toISOString(),
                'items' => $order->items->map(function ($i) {
                    return [
                        'id' => $i->id,
                        'menuItemId' => $i->menu_item_id,
                        'menuItemName' => $i->menu_item_name,
                        'quantity' => $i->quantity,
                        'price' => (float) $i->price,
                        'selectedVariant' => $i->selected_variant,
                        'selectedAddons' => $i->selected_addons,
                        'notes' => $i->notes,
                    ];
                }),
            ];

            BroadcastService::emitToRestaurant($owner->id, 'order:new', $formatted);

            return response()->json([
                'success' => true,
                'data' => [
                    'order' => $formatted,
                    'message' => 'Payment verified! Your order has been sent to the kitchen.',
                ]
            ]);
        });
    }

    /**
     * POST /api/public/orders/request-bill
     * Allows a table guest with a valid session token to request the final bill.
     */
    public function requestBill(Request $request)
    {
        $ownerId = (string) $request->input('ownerId', '');
        $tableNumber = (int) $request->input('tableNumber', 0);
        $sessionToken = (string) $request->input('sessionToken', '');

        if ($ownerId === '' || $tableNumber < 1 || $sessionToken === '') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MISSING_FIELDS', 'message' => 'ownerId, tableNumber and sessionToken are required'],
            ], 400);
        }

        $owner = Owner::where('id', $ownerId)->orWhere('username', $ownerId)->first();
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']], 404);
        }

        $table = Table::where('owner_id', $owner->id)
            ->where('table_number', $tableNumber)
            ->where('is_active', true)
            ->first();

        if (!$table || !SecurityService::verifySessionToken($sessionToken, $table->updated_at, $table->session_version, $table->id)) {
            return response()->json(['success' => false, 'error' => ['code' => 'SESSION_EXPIRED', 'message' => 'Session expired. Please scan the table QR again.']], 403);
        }

        Order::where('owner_id', $owner->id)
            ->where('table_number', $tableNumber)
            ->where('created_at', '>', $table->updated_at)
            ->whereNotIn('status', ['cancelled', 'pending_payment'])
            ->update(['bill_requested_at' => now()]);

        \App\Services\NotificationService::create(
            $owner->id,
            'bill_requested',
            "Bill Requested • Table #{$tableNumber}",
            "Guest at Table #{$tableNumber} has requested the final bill.",
            'owner',
            null,
            ['tableNumber' => $tableNumber],
            'high'
        );

        BroadcastService::emitToRestaurant($owner->id, 'service:request', [
            'id' => 'bill-' . $table->id . '-' . time(),
            'tableNumber' => $tableNumber,
            'type' => 'bill',
            'serviceName' => 'Bill Requested',
            'timestamp' => now()->toISOString(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bill requested! Our staff will bring your bill shortly.',
        ]);
    }
}
