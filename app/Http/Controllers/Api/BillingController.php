<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Table;
use App\Models\Order;
use App\Models\Owner;
use App\Models\PlatformSetting;
use App\Services\BroadcastService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');

        $tables = Table::where('owner_id', $user->id)
            ->where('is_active', true)
            ->where('table_number', '>', 0)
            ->orderBy('table_number', 'asc')
            ->get();

        // Strictly isolate Table Billing to dine-in table orders (never takeaway or room_service)
        $orders = Order::where('owner_id', $user->id)
            ->where('table_number', '>', 0)
            ->where(function ($q) {
                $q->where('order_type', 'dine_in')
                  ->orWhereNull('order_type');
            })
            ->whereNotIn('status', ['cancelled', 'pending_payment'])
            ->with('items')
            ->orderBy('created_at', 'asc')
            ->get();

        $result = $tables->map(function ($table) use ($orders) {
            $sessionOrders = $orders->filter(function ($order) use ($table) {
                $isDineIn = $order->order_type === null || $order->order_type === 'dine_in';
                return $isDineIn
                    && (int) $order->table_number === (int) $table->table_number
                    && $order->created_at > $table->updated_at;
            })->values();

            if ($sessionOrders->isEmpty()) {
                return [
                    'tableId' => $table->id,
                    'tableNumber' => $table->table_number,
                    'status' => 'idle',
                    'session' => null,
                ];
            }

            $servedOrders = $sessionOrders->filter(fn($o) => $o->status === 'completed')->values();
            $unservedOrders = $sessionOrders->filter(fn($o) => $o->status !== 'completed')->values();

            $itemMap = [];
            $totalAmount = 0.0;
            $paidOnlineAmount = 0.0;
            $allCompleted = $sessionOrders->isNotEmpty() && $sessionOrders->every(fn($o) => $o->status === 'completed');

            // Include served (completed) orders, separating already online-paid orders from cash due
            foreach ($servedOrders as $order) {
                if ($order->payment_status === 'paid' && $order->payment_method === 'razorpay') {
                    $paidOnlineAmount += (float) $order->total_amount;
                } else {
                    $totalAmount += (float) $order->total_amount;
                }
                foreach ($order->items as $item) {
                    $key = $item->menu_item_name . '|' . ($item->selected_variant ?? '') . '|' . json_encode($item->selected_addons ?? []);
                    $price = (float) $item->price;
                    if (isset($itemMap[$key])) {
                        $itemMap[$key]['quantity'] += $item->quantity;
                    } else {
                        $itemMap[$key] = [
                            'menuItemName' => $item->menu_item_name,
                            'quantity' => $item->quantity,
                            'price' => $price,
                            'selectedVariant' => $item->selected_variant,
                            'selectedAddons' => $item->selected_addons,
                            'notes' => $item->notes,
                        ];
                    }
                }
            }

            // Track unserved items so cashier is informed
            $unservedItems = [];
            foreach ($unservedOrders as $order) {
                foreach ($order->items as $item) {
                    $unservedItems[] = [
                        'menuItemName' => $item->menu_item_name,
                        'quantity' => $item->quantity,
                        'price' => (float) $item->price,
                        'selectedVariant' => $item->selected_variant,
                        'selectedAddons' => $item->selected_addons,
                        'notes' => $item->notes,
                        'status' => $order->status,
                    ];
                }
            }

            return [
                'tableId' => $table->id,
                'tableNumber' => $table->table_number,
                'status' => $allCompleted ? 'completed_unpaid' : 'active',
                'session' => [
                    'orders' => $sessionOrders->map(function ($o) {
                        return [
                            'id' => $o->id,
                            'status' => $o->status,
                            'isServed' => $o->status === 'completed',
                            'paymentMethod' => $o->payment_method,
                            'paymentStatus' => $o->payment_status,
                            'totalAmount' => (float) $o->total_amount,
                            'createdAt' => $o->created_at->toISOString(),
                        ];
                    }),
                    'items' => array_values($itemMap),
                    'totalAmount' => round($totalAmount, 2),
                    'paidOnlineAmount' => round($paidOnlineAmount, 2),
                    'servedOrdersCount' => $servedOrders->count(),
                    'unservedOrdersCount' => $unservedOrders->count(),
                    'unservedItems' => $unservedItems,
                    'createdAt' => $sessionOrders[0]->created_at->toISOString(),
                ]
            ];
        });

        $owner = Owner::find($user->id);
        $currencySymbol = (string) PlatformSetting::get('currency_symbol', '₹');
        $currencyCode = (string) PlatformSetting::get('currency_code', 'INR');

        $venueInfo = [
            'name' => $owner?->restaurant_name ?: 'Restaurant',
            'logoUrl' => $owner?->logo_url ?: '',
            'address' => $owner?->address ?: '',
            'phone' => $owner?->phone ?: '',
            'email' => $owner?->email ?: '',
            'upiId' => $owner?->upi_id ?: '',
            'gstin' => $owner?->gstin ?: '',
            'fssaiNumber' => $owner?->fssai_number ?: '',
            'taxRate' => (float) ($owner?->tax_rate ?? 0),
            'currencySymbol' => $currencySymbol,
            'currencyCode' => $currencyCode,
            'businessType' => $owner?->business_type ?: 'RESTAURANT',
        ];

        return response()->json(['success' => true, 'data' => $result, 'venue' => $venueInfo]);
    }

    public function settle(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $tableNumber = (int) $request->input('tableNumber');

        if (!$tableNumber) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MISSING_FIELDS', 'message' => 'tableNumber is required']
            ], 400);
        }

        $table = Table::where('owner_id', $user->id)
            ->where('table_number', $tableNumber)
            ->first();

        if (!$table) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Table not found']], 404);
        }

        $txResult = DB::transaction(function () use ($user, $tableNumber, $table, $request) {
            $lockedTable = Table::where('id', $table->id)->lockForUpdate()->first();

            $sessionOrders = Order::where('owner_id', $user->id)
                ->where('table_number', $tableNumber)
                ->where(function ($q) {
                    $q->where('order_type', 'dine_in')
                      ->orWhereNull('order_type');
                })
                ->where('created_at', '>', $lockedTable->updated_at)
                ->whereNotIn('status', ['cancelled', 'pending_payment'])
                ->with('items.menuItem.category')
                ->get();

            $pending = $sessionOrders->filter(fn ($o) => in_array($o->status, ['pending', 'preparing', 'ready'], true))->values();

            if ($pending->isNotEmpty()) {
                Order::whereIn('id', $pending->pluck('id'))
                    ->update([
                        'status' => 'completed',
                        'completed_at' => Carbon::now(),
                    ]);
            }

            // Build persistent Bill record (supports optional discount, coupon, tip, amountReceived, paymentMethod)
            $owner = Owner::find($user->id);
            $billItems = [];
            $paidOnline = 0.0;
            foreach ($sessionOrders as $ord) {
                if ($ord->payment_status === 'paid' && $ord->payment_method === 'razorpay') {
                    $paidOnline += (float) $ord->total_amount;
                }
                foreach ($ord->items as $it) {
                    $billItems[] = [
                        'menuItemId' => $it->menu_item_id,
                        'categoryId' => $it->menuItem?->category_id,
                        'name' => $it->menu_item_name,
                        'quantity' => (int) $it->quantity,
                        'price' => (float) $it->price,
                        'lineTotal' => (float) $it->price * (int) $it->quantity,
                        'taxRate' => $it->menuItem?->category?->tax_rate !== null ? (float) $it->menuItem->category->tax_rate : null,
                        'isComplimentary' => (bool) ($it->is_complimentary ?? false),
                    ];
                }
            }

            $createdBill = null;
            if ($owner && !empty($billItems)) {
                $grossFood = array_reduce($billItems, fn ($sum, $li) => $sum + ($li['isComplimentary'] ? 0 : $li['lineTotal']), 0.0);
                $discType = $request->input('discountType');
                $discVal = max(0.0, (float) $request->input('discountValue', 0));
                $manualDisc = $discType === 'percent'
                    ? round($grossFood * (min(100, $discVal) / 100), 2)
                    : ($discType === 'flat' ? min($grossFood, $discVal) : 0.0);

                $couponDisc = 0.0;
                $couponCode = null;
                $appliedCoupon = null;
                if ($request->filled('couponCode')) {
                    $cRes = \App\Services\BillingCalculatorService::validateCoupon($owner, (string) $request->input('couponCode'), $grossFood, null, $billItems);
                    if ($cRes['valid']) {
                        $couponDisc = (float) $cRes['discount'];
                        $appliedCoupon = $cRes['coupon'];
                        $couponCode = $appliedCoupon->code;
                    }
                }

                $tipAmount = max(0.0, (float) $request->input('tipAmount', 0));
                $amountReceived = max(0.0, (float) $request->input('amountReceived', 0));
                $paymentMethod = (string) ($request->input('paymentMethod') ?: ($paidOnline > 0 ? 'split' : 'cash'));

                $calc = \App\Services\BillingCalculatorService::calculate(
                    $owner,
                    $billItems,
                    0.0,
                    0.0,
                    $manualDisc,
                    $couponDisc,
                    $tipAmount,
                    0.0,
                    $paidOnline,
                    $amountReceived
                );

                $createdBill = \App\Models\Bill::create([
                    'bill_number' => \App\Services\BillingCalculatorService::nextBillNumber($owner->id),
                    'owner_id' => $owner->id,
                    'bill_type' => 'dine_in',
                    'line_items' => $billItems,
                    'food_subtotal' => $calc['foodSubtotal'],
                    'discount_amount' => $calc['discountAmount'],
                    'discount_reason' => $request->input('discountReason') ?: null,
                    'coupon_code' => $couponCode,
                    'service_charge_amount' => $calc['serviceChargeAmount'],
                    'tax_breakup' => $calc['taxBreakup'],
                    'total_tax' => $calc['totalTax'],
                    'round_off' => $calc['roundOff'],
                    'grand_total' => $calc['grandTotal'],
                    'interim_paid' => $paidOnline,
                    'balance_due' => 0.00,
                    'payment_status' => 'paid',
                    'payment_method' => $paymentMethod,
                    'amount_received' => $amountReceived > 0 ? $amountReceived : $calc['balanceDue'],
                    'change_returned' => $calc['changeReturned'],
                    'tip_amount' => $calc['tipAmount'],
                    'paid_at' => Carbon::now(),
                    'received_by' => $user->staffId ?? $user->id,
                    'generated_by' => $user->staffId ?? $user->id,
                    'notes' => "Table #{$tableNumber} session settlement",
                ]);

                if ($calc['balanceDue'] > 0) {
                    \App\Models\BillPayment::create([
                        'bill_id' => $createdBill->id,
                        'owner_id' => $owner->id,
                        'amount' => $calc['balanceDue'],
                        'payment_method' => $paymentMethod === 'split' ? 'cash' : $paymentMethod,
                        'is_interim' => false,
                        'received_by' => $user->staffId ?? $user->id,
                        'paid_at' => Carbon::now(),
                    ]);
                }

                if ($appliedCoupon && $couponDisc > 0) {
                    \App\Models\CouponRedemption::create([
                        'coupon_id' => $appliedCoupon->id,
                        'owner_id' => $owner->id,
                        'bill_id' => $createdBill->id,
                        'discount_amount' => $couponDisc,
                        'redeemed_at' => Carbon::now(),
                    ]);
                    $appliedCoupon->increment('used_count');
                }
            }

            // Mark all unsettled cash dine-in orders in this session as paid
            Order::where('owner_id', $user->id)
                ->where('table_number', $tableNumber)
                ->where(function ($q) {
                    $q->where('order_type', 'dine_in')
                      ->orWhereNull('order_type');
                })
                ->where('created_at', '>', $lockedTable->updated_at)
                ->where('status', 'completed')
                ->where('payment_status', '!=', 'paid')
                ->update([
                    'payment_status' => 'paid',
                ]);

            $lockedTable->session_version = ($lockedTable->session_version ?? 1) + 1;
            $lockedTable->touch();
            $lockedTable->save();

            return ['pending' => $pending, 'bill' => $createdBill];
        });

        $activeOrders = $txResult['pending'];
        $bill = $txResult['bill'];

        \App\Services\AuditService::log(
            'billing.table_settled',
            $user->id,
            'bill',
            $bill?->id,
            null,
            ['tableNumber' => $tableNumber, 'billNumber' => $bill?->bill_number, 'grandTotal' => $bill ? (float) $bill->grand_total : 0],
            $request->input('discountReason') ?: null,
            $request
        );

        // Realtime notifications
        foreach ($activeOrders as $order) {
            BroadcastService::emitToRestaurant($user->id, 'order:updated', [
                'id' => $order->id,
                'status' => 'completed'
            ]);
        }

        BroadcastService::emitToRestaurant($user->id, 'table:reset', ['tableNumber' => $tableNumber]);

        return response()->json([
            'success' => true,
            'data' => [
                'success' => true,
                'billId' => $bill?->id,
                'billNumber' => $bill?->bill_number,
                'changeReturned' => $bill ? (float) $bill->change_returned : 0,
            ],
            'message' => 'Table bill settled and session reset successfully.'
        ]);
    }
}
