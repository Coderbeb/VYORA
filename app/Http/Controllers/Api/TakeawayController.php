<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Owner;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\MenuItem;
use App\Models\MenuCategory;
use App\Services\BroadcastService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

class TakeawayController extends Controller
{
    /**
     * GET /api/public/takeaway/venues
     * Returns list of venues with takeaway enabled.
     */
    public function venues()
    {
        $venues = Owner::where('takeaway_enabled', true)
            ->where('role', '!=', 'SUPER_ADMIN')
            ->withCount(['menuItems' => function ($q) {
                $q->where('is_available', true);
            }])
            ->get([
                'id',
                'username',
                'restaurant_name',
                'logo_url',
                'cover_image_url',
                'cuisine',
                'address',
                'google_maps_link',
                'takeaway_enabled',
                'business_type',
                'razorpay_key_id',
                'razorpay_key_secret',
            ]);

        $mapped = $venues->map(function ($venue) {
            return [
                'id' => $venue->id,
                'username' => $venue->username,
                'restaurant_name' => $venue->restaurant_name,
                'logo_url' => $venue->logo_url,
                'cover_image_url' => $venue->cover_image_url,
                'cuisine' => $venue->cuisine,
                'address' => $venue->address,
                'google_maps_link' => $venue->google_maps_link,
                'takeaway_enabled' => (bool) $venue->takeaway_enabled,
                'business_type' => $venue->business_type,
                'menu_items_count' => $venue->menu_items_count,
                'hasPaymentKeys' => !empty($venue->razorpay_key_id) && !empty($venue->razorpay_key_secret),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $mapped,
        ]);
    }

    /**
     * Build (and cache) the public takeaway menu response payload for a venue.
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    public static function buildMenuPayload(string $restaurantIdentifier): array
    {
        $owner = Owner::where('role', '!=', 'SUPER_ADMIN')
            ->where(function ($q) use ($restaurantIdentifier) {
                $q->where('username', strtolower($restaurantIdentifier))
                  ->orWhere('username', $restaurantIdentifier)
                  ->orWhere('id', $restaurantIdentifier);
            })
            ->first();

        if (!$owner) {
            return [
                'status' => 404,
                'body' => [
                    'success' => false,
                    'error' => ['code' => 'NOT_FOUND', 'message' => 'Restaurant venue not found'],
                ],
            ];
        }

        if (!$owner->takeaway_enabled) {
            return [
                'status' => 403,
                'body' => [
                    'success' => false,
                    'error' => [
                        'code' => 'TAKEAWAY_DISABLED',
                        'message' => 'Online takeaway ordering is currently paused. Please visit the restaurant directly to place your order.',
                    ],
                ],
            ];
        }

        $data = Cache::remember("takeaway_menu_v1_{$owner->id}", 300, function () use ($owner) {
            $categories = MenuCategory::where('owner_id', $owner->id)
                ->orderBy('sort_order', 'asc')
                ->with(['menuItems' => function ($q) {
                    $q->where('is_available', true);
                }])
                ->get();

            $allItems = $categories->flatMap(fn ($cat) => $cat->menuItems);
            $avgPrepTime = (int) ($allItems->avg('preparation_time') ?: 20);
            $hasPaymentKeys = !empty($owner->razorpay_key_id) && !empty($owner->razorpay_key_secret);

            return [
                'restaurant' => [
                    'id' => $owner->id,
                    'name' => $owner->restaurant_name,
                    'username' => $owner->username,
                    'logoUrl' => $owner->logo_url,
                    'coverImageUrl' => $owner->cover_image_url,
                    'address' => $owner->address,
                    'googleMapsLink' => $owner->google_maps_link,
                    'phone' => $owner->phone,
                    'cuisine' => $owner->cuisine,
                    'takeawayEnabled' => (bool) $owner->takeaway_enabled,
                    'takeawayAvailable' => (bool) $owner->takeaway_enabled && $hasPaymentKeys,
                    'upiId' => $owner->upi_id ?: '',
                    'hasPaymentKeys' => $hasPaymentKeys,
                ],
                'estimatedPrepTime' => $avgPrepTime,
                'categories' => $categories->map(function ($cat) {
                    return [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'description' => $cat->description,
                        'items' => $cat->menuItems->map(function ($item) {
                            return [
                                'id' => $item->id,
                                'name' => $item->name,
                                'description' => $item->description,
                                'price' => (float) $item->price,
                                'imageUrl' => $item->image_url,
                                'preparationTime' => $item->preparation_time,
                                'isVeg' => (bool) $item->is_veg,
                                'modifiers' => $item->modifiers,
                            ];
                        })->values()->all(),
                    ];
                })->values()->all(),
            ];
        });

        return [
            'status' => 200,
            'body' => [
                'success' => true,
                'data' => $data,
            ],
        ];
    }

    /**
     * GET /api/public/takeaway/menu
     * Returns restaurant public profile + menu categories & items for takeaway ordering.
     */
    public function menu(Request $request)
    {
        $restaurantIdentifier = $request->query('restaurant');

        if (!$restaurantIdentifier) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MISSING_RESTAURANT', 'message' => 'Restaurant identifier is required']
            ], 400);
        }

        $result = self::buildMenuPayload((string) $restaurantIdentifier);
        $response = response()->json($result['body'], $result['status']);

        if ($result['status'] === 200) {
            $response->header('Cache-Control', 'public, max-age=30, stale-while-revalidate=120');
        }

        return $response;
    }

    /**
     * POST /api/public/takeaway/create-order
     * Creates an order with status 'pending_payment' and initializes Razorpay using the RESTAURANT'S OWN keys.
     */
    public function createOrder(Request $request)
    {
        $validated = $request->validate([
            'restaurant_id' => 'required|string',
            'customer_name' => 'required|string|max:150',
            'customer_phone' => 'required|string|max:25',
            'notes' => 'nullable|string|max:500',
            'payment_method' => 'nullable|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.menuItemId' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.selectedVariant' => 'nullable',
            'items.*.selectedAddons' => 'nullable|array',
            'items.*.notes' => 'nullable|string|max:255',
        ]);

        $restaurantIdentifier = $validated['restaurant_id'];
        $owner = Owner::where('role', '!=', 'SUPER_ADMIN')
            ->where(function ($q) use ($restaurantIdentifier) {
                $q->where('username', strtolower($restaurantIdentifier))
                  ->orWhere('username', $restaurantIdentifier)
                  ->orWhere('id', $restaurantIdentifier);
            })
            ->first();

        if (!$owner) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_FOUND', 'message' => 'Restaurant venue not found']
            ], 404);
        }

        if (!$owner->takeaway_enabled) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'TAKEAWAY_DISABLED', 'message' => 'Online takeaway ordering is paused. Please visit the restaurant directly to place your order.']
            ], 403);
        }

        $requestedPaymentMethod = strtolower(trim((string) ($validated['payment_method'] ?? 'razorpay')));
        if ($requestedPaymentMethod !== '' && $requestedPaymentMethod !== 'razorpay') {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ONLINE_PAYMENT_REQUIRED',
                    'message' => 'Takeaway requires prepaid online payment (UPI / Card via Razorpay). Pay-at-pickup is unavailable — please visit the restaurant to order in person.'
                ]
            ], 422);
        }

        $hasRazorpay = !empty($owner->razorpay_key_id) && !empty($owner->razorpay_key_secret);
        if (!$hasRazorpay) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GATEWAY_NOT_CONFIGURED',
                    'message' => 'Online takeaway ordering is unavailable for this restaurant. Please visit the restaurant directly to place your order.'
                ]
            ], 422);
        }

        $paymentMethod = 'razorpay';

        // Validate menu items & calculate price server-side
        $itemIds = array_values(array_filter(array_column($validated['items'], 'menuItemId'), fn ($id) => is_string($id) && $id !== ''));
        $menuItems = MenuItem::whereIn('id', $itemIds)
            ->where('owner_id', $owner->id)
            ->where('is_available', true)
            ->get()
            ->keyBy('id');

        if ($menuItems->count() !== count(array_unique($itemIds))) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_ITEMS', 'message' => 'One or more items in your cart are no longer available.']
            ], 400);
        }

        $totalAmount = 0.0;
        $maxPrepTime = 15;
        $orderItemsData = [];

        foreach ($validated['items'] as $itemData) {
            $menuItem = $menuItems->get($itemData['menuItemId']);
            if (!$menuItem) continue;

            $qty = max(1, min(100, (int) $itemData['quantity']));
            $basePrice = max(0.0, (float) $menuItem->price);

            $verifiedModifiers = \App\Services\SecurityService::resolveVerifiedItemModifiers(
                is_array($menuItem->modifiers) ? $menuItem->modifiers : null,
                $itemData['selectedVariant'] ?? null,
                $itemData['selectedAddons'] ?? null
            );

            $itemNotes = trim((string) ($itemData['notes'] ?? '')) ?: null;
            $unitPrice = max(0.0, $basePrice + $verifiedModifiers['extra']);
            $totalAmount += $unitPrice * $qty;
            $maxPrepTime = max($maxPrepTime, (int) $menuItem->preparation_time);

            $orderItemsData[] = [
                'menu_item_id' => $menuItem->id,
                'menu_item_name' => $menuItem->name,
                'quantity' => $qty,
                'price' => $unitPrice,
                'selected_variant' => $verifiedModifiers['variant_name'],
                'selected_addons' => count($verifiedModifiers['addons']) > 0 ? $verifiedModifiers['addons'] : null,
                'notes' => $itemNotes,
            ];
        }

        $hasVariantCol = Schema::hasColumn('order_items', 'selected_variant');
        $hasAddonsCol = Schema::hasColumn('order_items', 'selected_addons');
        $hasNotesCol = Schema::hasColumn('order_items', 'notes');

        $amountInPaise = (int) round($totalAmount * 100);
        if ($amountInPaise < 100) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_AMOUNT', 'message' => 'Online Razorpay payment requires a minimum order total of ₹1.00.']
            ], 422);
        }

        // Create Order & sequential daily pickup token inside locked transaction
        $order = DB::transaction(function () use ($owner, $validated, $totalAmount, $maxPrepTime, $orderItemsData, $paymentMethod, $hasVariantCol, $hasAddonsCol, $hasNotesCol) {
            $dayStartUtc = \Carbon\Carbon::today('Asia/Kolkata')->utc();
            $dayEndUtc = \Carbon\Carbon::tomorrow('Asia/Kolkata')->utc();
            $todayCount = Order::where('owner_id', $owner->id)
                ->where('order_type', 'takeaway')
                ->whereBetween('created_at', [$dayStartUtc, $dayEndUtc])
                ->lockForUpdate()
                ->count();
            $pickupToken = '#TK-' . str_pad($todayCount + 1, 3, '0', STR_PAD_LEFT);

            $createdOrder = Order::create([
                'owner_id' => $owner->id,
                'order_type' => 'takeaway',
                'table_number' => 0,
                'customer_name' => trim($validated['customer_name']),
                'customer_phone' => trim($validated['customer_phone']),
                'pickup_token' => $pickupToken,
                'total_amount' => $totalAmount,
                'estimated_time' => $maxPrepTime,
                'status' => 'pending_payment',
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
                'notes' => trim($validated['notes'] ?? '') ?: null,
            ]);

            foreach ($orderItemsData as $itemData) {
                $itemPayload = [
                    'order_id' => $createdOrder->id,
                    'menu_item_id' => $itemData['menu_item_id'],
                    'menu_item_name' => $itemData['menu_item_name'],
                    'quantity' => $itemData['quantity'],
                    'price' => $itemData['price'],
                ];
                if ($hasVariantCol) $itemPayload['selected_variant'] = $itemData['selected_variant'];
                if ($hasAddonsCol) $itemPayload['selected_addons'] = $itemData['selected_addons'];
                if ($hasNotesCol) $itemPayload['notes'] = $itemData['notes'];

                OrderItem::create($itemPayload);
            }

            return $createdOrder;
        });

        $pickupToken = $order->pickup_token;

        // Initialize Razorpay Order strictly using this restaurant's own credentials
        $receipt = 'tk_' . substr(str_replace('-', '', $order->id), 0, 16);

        $rzpPayload = [
            'amount' => $amountInPaise,
            'currency' => 'INR',
            'receipt' => $receipt,
            'notes' => [
                'order_id' => $order->id,
                'pickup_token' => $pickupToken,
                'restaurant' => $owner->restaurant_name,
                'customer' => $validated['customer_name'],
                'type' => 'takeaway',
            ],
        ];

        try {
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

            if ($curlError) {
                Log::error('Takeaway Razorpay cURL error: ' . $curlError);
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'GATEWAY_ERROR', 'message' => 'Payment gateway connection error. Please try again.']
                ], 502);
            }

            $rzpOrder = is_string($response) ? json_decode($response, true) : null;

            if ($httpCode !== 200 || empty($rzpOrder['id'])) {
                $errorDesc = $rzpOrder['error']['description'] ?? 'Razorpay order creation failed';
                Log::error('Takeaway Razorpay API error: ' . $errorDesc);
                $order->payment_status = 'failed';
                $order->status = 'cancelled';
                $order->cancellation_reason = 'Gateway initialization failed';
                $order->save();
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'RZP_ORDER_FAILED', 'message' => 'Online payment setup failed: ' . $errorDesc . '. Please try again or visit the restaurant to order.']
                ], 400);
            }

            $order->razorpay_order_id = $rzpOrder['id'];
            $order->save();

            return response()->json([
                'success' => true,
                'data' => [
                    'order_id' => $order->id,
                    'pickup_token' => $pickupToken,
                    'razorpay_order_id' => $rzpOrder['id'],
                    'razorpay_key_id' => $owner->razorpay_key_id, // Restaurant's key for frontend checkout
                    'amount' => $amountInPaise,
                    'currency' => 'INR',
                    'restaurant_name' => $owner->restaurant_name,
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'callback_url' => url('/api/public/takeaway/payment-callback?order_id=' . urlencode($order->id)),
                ]
            ], 201);

        } catch (\Throwable $e) {
            Log::error('Takeaway order payment error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => ['code' => 'GATEWAY_EXCEPTION', 'message' => 'Unable to initiate payment. Please try again.']
            ], 500);
        }
    }

    /**
     * Atomically verify Razorpay payment signature and dispatch confirmed takeaway order to kitchen.
     *
     * @return array{ok: bool, status: int, code?: string, message: string, order?: Order, owner?: Owner, tracking_url?: string}
     */
    private function finalizeVerifiedPayment(string $orderId, string $razorpayOrderId, string $razorpayPaymentId, string $razorpaySignature, bool $idempotentOnAlreadyPaid = false): array
    {
        return DB::transaction(function () use ($orderId, $razorpayOrderId, $razorpayPaymentId, $razorpaySignature, $idempotentOnAlreadyPaid) {
            $order = Order::with('items')->lockForUpdate()->find($orderId);
            if (!$order) {
                return ['ok' => false, 'status' => 404, 'code' => 'NOT_FOUND', 'message' => 'Order not found'];
            }

            $owner = Owner::find($order->owner_id);
            if (!$owner) {
                return ['ok' => false, 'status' => 404, 'code' => 'NOT_FOUND', 'message' => 'Venue not found'];
            }

            $cleanToken = ltrim((string) $order->pickup_token, '#');
            $trackingUrl = "/takeaway/{$owner->username}/track/{$cleanToken}";

            if ($order->payment_status === 'paid' && $idempotentOnAlreadyPaid && $order->razorpay_payment_id === $razorpayPaymentId) {
                return [
                    'ok' => true,
                    'status' => 200,
                    'order' => $order,
                    'owner' => $owner,
                    'tracking_url' => $trackingUrl,
                    'message' => 'Order confirmed! Show your token at the counter.',
                ];
            }

            if ($order->payment_status === 'paid' || $order->status !== 'pending_payment') {
                return [
                    'ok' => false,
                    'status' => 409,
                    'code' => 'ORDER_ALREADY_FINALIZED',
                    'message' => 'This order payment has already been finalized.',
                    'owner' => $owner,
                ];
            }

            if (empty($order->razorpay_order_id) || !hash_equals((string) $order->razorpay_order_id, $razorpayOrderId)) {
                return [
                    'ok' => false,
                    'status' => 400,
                    'code' => 'ORDER_MISMATCH',
                    'message' => 'Razorpay order ID does not match this order.',
                    'owner' => $owner,
                ];
            }

            $replayExists = Order::where('razorpay_payment_id', $razorpayPaymentId)
                ->where('id', '!=', $order->id)
                ->exists();
            if ($replayExists) {
                return [
                    'ok' => false,
                    'status' => 409,
                    'code' => 'REPLAY_DETECTED',
                    'message' => 'This payment ID has already been redeemed.',
                    'owner' => $owner,
                ];
            }

            if (empty($owner->razorpay_key_id) || empty($owner->razorpay_key_secret)) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'code' => 'GATEWAY_NOT_CONFIGURED',
                    'message' => 'Payment gateway is not configured for this venue.',
                    'owner' => $owner,
                ];
            }

            // Venue's own Razorpay secret is mandatory for cryptographic HMAC verification
            $expectedSignature = hash_hmac(
                'sha256',
                $razorpayOrderId . '|' . $razorpayPaymentId,
                $owner->razorpay_key_secret
            );

            if (!hash_equals($expectedSignature, $razorpaySignature)) {
                Log::warning('Takeaway payment signature mismatch', [
                    'order_id' => $order->id,
                    'owner_id' => $order->owner_id,
                    'razorpay_order_id' => $razorpayOrderId,
                ]);

                return [
                    'ok' => false,
                    'status' => 400,
                    'code' => 'INVALID_SIGNATURE',
                    'message' => 'Payment verification failed. If money was debited, it will be refunded.',
                    'owner' => $owner,
                ];
            }

            // Payment verified! Order moves to 'pending' (visible to kitchen)
            $order->status = 'pending';
            $order->payment_status = 'paid';
            $order->payment_method = 'razorpay';
            $order->razorpay_order_id = $razorpayOrderId;
            $order->razorpay_payment_id = $razorpayPaymentId;
            $order->save();

            $formatted = [
                'id' => $order->id,
                'ownerId' => $order->owner_id,
                'orderType' => 'takeaway',
                'tableNumber' => 0,
                'customerName' => $order->customer_name,
                'customerPhone' => $order->customer_phone,
                'pickupToken' => $order->pickup_token,
                'totalAmount' => (float) $order->total_amount,
                'estimatedTime' => $order->estimated_time,
                'status' => $order->status,
                'paymentMethod' => $order->payment_method,
                'paymentStatus' => $order->payment_status,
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

            // Broadcast to KDS and Kitchen
            BroadcastService::emitToRestaurant($owner->id, 'order:new', $formatted);

            return [
                'ok' => true,
                'status' => 200,
                'order' => $order,
                'owner' => $owner,
                'tracking_url' => $trackingUrl,
                'message' => 'Order confirmed! Show your token at the counter.',
            ];
        });
    }

    /**
     * POST /api/public/takeaway/verify-payment
     * Verifies the Razorpay payment signature using the RESTAURANT'S secret key,
     * updates order status to 'pending', and pushes to KDS.
     */
    public function verifyPayment(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|uuid|exists:orders,id',
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $result = $this->finalizeVerifiedPayment(
            $validated['order_id'],
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        );

        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => ['code' => $result['code'] ?? 'VERIFICATION_FAILED', 'message' => $result['message']],
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'order_id' => $result['order']->id,
                'pickup_token' => $result['order']->pickup_token,
                'tracking_url' => $result['tracking_url'],
                'message' => $result['message'],
            ],
        ]);
    }

    /**
     * POST /api/public/takeaway/payment-callback
     * Server-side Razorpay redirect callback for mobile UPI Intent / WebView browsers.
     */
    public function paymentCallback(Request $request)
    {
        $orderId = (string) ($request->query('order_id') ?? $request->input('order_id') ?? '');
        $razorpayOrderId = (string) $request->input('razorpay_order_id', '');
        $razorpayPaymentId = (string) $request->input('razorpay_payment_id', '');
        $razorpaySignature = (string) $request->input('razorpay_signature', '');

        $order = $orderId !== ''
            ? Order::find($orderId)
            : ($razorpayOrderId !== '' ? Order::where('razorpay_order_id', $razorpayOrderId)->first() : null);

        $owner = $order ? Owner::find($order->owner_id) : null;
        $fallbackBase = $owner ? "/takeaway/{$owner->username}" : '/takeaway';

        $errorPayload = $request->input('error');
        if (is_array($errorPayload) || $razorpayPaymentId === '' || $razorpaySignature === '' || $razorpayOrderId === '') {
            $errDesc = is_array($errorPayload)
                ? (string) ($errorPayload['description'] ?? $errorPayload['reason'] ?? 'Payment was cancelled or failed.')
                : 'Payment was cancelled or incomplete. Please try again.';
            return redirect($fallbackBase . '?payment_error=' . urlencode($errDesc));
        }

        if (!$order) {
            return redirect($fallbackBase . '?payment_error=' . urlencode('Order could not be matched.'));
        }

        $result = $this->finalizeVerifiedPayment(
            $order->id,
            $razorpayOrderId,
            $razorpayPaymentId,
            $razorpaySignature,
            true
        );

        if (!$result['ok']) {
            return redirect($fallbackBase . '?payment_error=' . urlencode($result['message']));
        }

        return redirect($result['tracking_url']);
    }

    /**
     * GET /api/public/takeaway/track
     * Live tracking for customer order status by pickup token or order ID.
     */
    public function track(Request $request)
    {
        $restaurantIdentifier = $request->query('restaurant');
        $token = $request->query('token');

        if (!$restaurantIdentifier || !$token) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MISSING_PARAMS', 'message' => 'Restaurant and token are required']
            ], 400);
        }

        $owner = Owner::where('role', '!=', 'SUPER_ADMIN')
            ->where(function ($q) use ($restaurantIdentifier) {
                $q->where('username', strtolower($restaurantIdentifier))
                  ->orWhere('username', $restaurantIdentifier)
                  ->orWhere('id', $restaurantIdentifier);
            })
            ->first();

        if (!$owner) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_FOUND', 'message' => 'Restaurant venue not found']
            ], 404);
        }

        $normalizedToken = str_starts_with($token, '#') ? $token : '#' . $token;
        $isUuid = \Illuminate\Support\Str::isUuid($token);

        $order = Order::where('owner_id', $owner->id)
            ->where('order_type', 'takeaway')
            ->where(function ($q) use ($normalizedToken, $token, $isUuid) {
                if ($isUuid) {
                    $q->where('id', $token);
                } else {
                    $q->where('pickup_token', $normalizedToken)
                      ->where('created_at', '>=', now()->subHours(48));
                }
            })
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ORDER_NOT_FOUND', 'message' => 'Pickup order not found']
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'orderId' => $order->id,
                'pickupToken' => $order->pickup_token,
                'status' => $order->status, // pending, preparing, ready, completed, cancelled
                'paymentStatus' => $order->payment_status,
                'paymentMethod' => $order->payment_method,
                'customerName' => $order->customer_name,
                'totalAmount' => (float) $order->total_amount,
                'estimatedTime' => $order->estimated_time,
                'pickupReadyAt' => $order->pickup_ready_at ? $order->pickup_ready_at->toISOString() : null,
                'createdAt' => $order->created_at->toISOString(),
                'restaurant' => [
                    'id' => $owner->id,
                    'name' => $owner->restaurant_name,
                    'username' => $owner->username,
                    'address' => $owner->address,
                    'googleMapsLink' => $owner->google_maps_link,
                    'phone' => $owner->phone,
                    'upiId' => $owner->upi_id,
                ],
                'items' => $order->items->map(function ($i) {
                    return [
                        'name' => $i->menu_item_name,
                        'quantity' => $i->quantity,
                        'price' => (float) $i->price,
                        'selectedVariant' => $i->selected_variant,
                        'selectedAddons' => $i->selected_addons,
                    ];
                })
            ]
        ]);
    }
}
