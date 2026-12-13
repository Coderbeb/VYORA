<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Owner;
use App\Models\SubscriptionPlan;
use App\Models\PlatformSetting;
use Illuminate\Support\Str;

class PlanUpgradeController extends Controller
{
    /**
     * GET /api/plans/available
     * Returns all available plans the owner can upgrade to, excluding their current plan.
     */
    public function available(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::with('plan')->find($user->id);

        if (!$owner) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_FOUND', 'message' => 'Owner not found']
            ], 404);
        }

        $owner->syncSubscriptionExpiry();
        $businessType = $owner->business_type ?? 'RESTAURANT';
        $currentPlanId = $owner->plan_id;

        // Fetch plans matching the owner's business type, OR COMBO plans
        $plans = SubscriptionPlan::where(function ($q) use ($businessType) {
                $q->where('business_type', $businessType)
                  ->orWhere('business_type', 'COMBO');
            })
            ->orderBy('price', 'asc')
            ->get()
            ->map(function ($plan) use ($currentPlanId) {
                return [
                    'id' => $plan->id,
                    'tier' => $plan->tier,
                    'business_type' => $plan->business_type,
                    'price' => (float) $plan->price,
                    'half_yearly_price' => $plan->getHalfYearlyTotal(),
                    'allow_monthly' => $plan->allow_monthly !== null ? (bool) $plan->allow_monthly : true,
                    'allow_half_yearly' => $plan->allow_half_yearly !== null ? (bool) $plan->allow_half_yearly : true,
                    'max_tables' => $plan->max_tables,
                    'max_rooms' => $plan->max_rooms,
                    'features' => $plan->features ?? [],
                    'is_current' => $plan->id === $currentPlanId,
                ];
            });

        // Get currency settings
        $currencySymbol = PlatformSetting::get('currency_symbol', '₹');
        $currencyCode = PlatformSetting::get('currency_code', 'INR');

        return response()->json([
            'success' => true,
            'data' => [
                'plans' => $plans,
                'current_plan_id' => $currentPlanId,
                'business_type' => $businessType,
                'currency_symbol' => $currencySymbol,
                'currency_code' => $currencyCode,
            ]
        ]);
    }

    /**
     * POST /api/plans/create-order
     * Creates a Razorpay order for plan upgrade payment.
     */
    public function createOrder(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|uuid|exists:subscription_plans,id',
            'billing_cycle' => 'nullable|in:monthly,half_yearly',
        ]);

        $billingCycle = $request->input('billing_cycle', 'monthly');

        $user = $request->attributes->get('auth_user');
        $owner = Owner::with('plan')->find($user->id);

        if (!$owner) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_FOUND', 'message' => 'Owner not found']
            ], 404);
        }

        $owner->syncSubscriptionExpiry();
        $newPlan = SubscriptionPlan::find($request->input('plan_id'));

        if (!$newPlan) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'PLAN_NOT_FOUND', 'message' => 'Selected plan not found']
            ], 404);
        }

        // Verify plan belongs to owner's business vertical (or COMBO)
        $biz = $owner->business_type ?? 'RESTAURANT';
        $allowedPlanTypes = match ($biz) {
            'BOTH' => ['BOTH', 'COMBO', 'RESTAURANT', 'HOTEL'],
            'HOTEL' => ['HOTEL', 'COMBO'],
            default => ['RESTAURANT', 'COMBO'],
        };
        if (!in_array($newPlan->business_type, $allowedPlanTypes, true)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'PLAN_MISMATCH', 'message' => 'Selected plan is not compatible with your business type']
            ], 422);
        }

        $allowMonthly = $newPlan->allow_monthly !== null ? (bool) $newPlan->allow_monthly : true;
        $allowHalfYearly = $newPlan->allow_half_yearly !== null ? (bool) $newPlan->allow_half_yearly : true;
        $isFreePlan = (float) $newPlan->price <= 0
            && (float) ($newPlan->half_yearly_price ?? 0) <= 0
            && strtoupper((string) $newPlan->tier) === 'FREE';

        // Don't allow "upgrading" to the same FREE plan (paid plans can be renewed)
        if ($owner->plan_id === $newPlan->id && $isFreePlan) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'SAME_PLAN', 'message' => 'You are already on this free plan']
            ], 400);
        }

        // Enforce allowed billing cycles for paid plans before gateway dispatch
        if (!$isFreePlan) {
            if ($billingCycle === 'monthly' && !$allowMonthly) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'BILLING_CYCLE_DISABLED', 'message' => 'Monthly billing is not enabled for this plan. Please choose Half-Yearly.'],
                ], 422);
            }
            if ($billingCycle === 'half_yearly' && !$allowHalfYearly) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'BILLING_CYCLE_DISABLED', 'message' => 'Half-Yearly billing is not enabled for this plan. Please choose Monthly.'],
                ], 422);
            }
        }

        // Compute exact charge amount for selected billing cycle
        $monthlyPrice = (float) $newPlan->price;
        $chargeAmount = $billingCycle === 'half_yearly'
            ? $newPlan->getHalfYearlyTotal()
            : $monthlyPrice;

        // Free plans switch immediately without calling Razorpay
        if ($isFreePlan || $chargeAmount <= 0) {
            $owner->plan_id = $newPlan->id;
            $owner->subscription_status = 'active';
            $owner->subscription_expires_at = null;
            $owner->billing_cycle = null;
            $owner->save();
            \Illuminate\Support\Facades\Cache::forget("owner_account_status_{$owner->id}");

            return response()->json([
                'success' => true,
                'data' => [
                    'free_upgrade' => true,
                    'message' => 'Switched to ' . $newPlan->tier . ' plan successfully',
                    'plan' => $newPlan,
                ]
            ]);
        }

        // Load Razorpay credentials strictly from Vyora Platform settings (never venue owner keys)
        $razorpayKeyId = trim((string) PlatformSetting::get('razorpay_key_id', ''));
        $razorpayKeySecret = trim((string) PlatformSetting::get('razorpay_key_secret', ''));
        $gatewayMode = PlatformSetting::get('payment_gateway_mode', 'manual');
        $platformName = (string) PlatformSetting::get('platform_name', 'Vyora');

        if ($gatewayMode !== 'razorpay' || empty($razorpayKeyId) || empty($razorpayKeySecret)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GATEWAY_NOT_ACTIVE',
                    'message' => 'Online Razorpay checkout is not active right now. Please contact your platform administrator for paid plan activation.'
                ]
            ], 422);
        }

        $amountInPaise = (int) round($chargeAmount * 100);
        $currencyCode = PlatformSetting::get('currency_code', 'INR');
        $receiptId = 'plan_' . Str::random(16);

        $orderData = [
            'amount' => $amountInPaise,
            'currency' => strtoupper($currencyCode),
            'receipt' => $receiptId,
            'notes' => [
                'owner_id' => $owner->id,
                'owner_username' => $owner->username,
                'plan_id' => $newPlan->id,
                'plan_tier' => $newPlan->tier,
                'billing_cycle' => $billingCycle,
                'venue_name' => $owner->restaurant_name,
            ],
        ];

        try {
            $ch = curl_init('https://api.razorpay.com/v1/orders');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_USERPWD => $razorpayKeyId . ':' . $razorpayKeySecret,
                CURLOPT_POSTFIELDS => json_encode($orderData),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'GATEWAY_ERROR', 'message' => 'Payment gateway connection failed: ' . $curlError]
                ], 502);
            }

            $rzpOrder = json_decode($response, true);

            if ($httpCode !== 200 || empty($rzpOrder['id'])) {
                $errorDesc = $rzpOrder['error']['description'] ?? 'Unknown Razorpay error';
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'RZP_ORDER_FAILED', 'message' => 'Razorpay order creation failed: ' . $errorDesc]
                ], 400);
            }

            \Illuminate\Support\Facades\DB::table('plan_upgrade_orders')->insert([
                'id' => Str::uuid()->toString(),
                'owner_id' => $owner->id,
                'plan_id' => $newPlan->id,
                'billing_cycle' => $billingCycle,
                'amount' => $chargeAmount,
                'currency' => strtoupper($currencyCode),
                'razorpay_order_id' => $rzpOrder['id'],
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'razorpay_order_id' => $rzpOrder['id'],
                    'razorpay_key_id' => $razorpayKeyId,
                    'platform_name' => $platformName,
                    'amount' => $amountInPaise,
                    'currency' => strtoupper($currencyCode),
                    'plan' => $newPlan,
                    'owner_name' => $owner->owner_name ?? $owner->restaurant_name,
                    'owner_email' => $owner->email,
                    'owner_phone' => $owner->phone ?? '',
                    'venue_name' => $owner->restaurant_name,
                    'receipt' => $receiptId,
                ]
            ]);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Razorpay order creation error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => ['code' => 'GATEWAY_ERROR', 'message' => 'Payment gateway error. Please try again.']
            ], 500);
        }
    }

    /**
     * POST /api/plans/verify-payment
     * Verifies Razorpay payment signature and upgrades the plan atomically.
     */
    public function verifyPayment(Request $request)
    {
        $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
            'plan_id' => 'required|uuid|exists:subscription_plans,id',
        ]);

        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);

        if (!$owner) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_FOUND', 'message' => 'Owner not found']
            ], 404);
        }

        $razorpayKeySecret = PlatformSetting::get('razorpay_key_secret', '');

        if (empty($razorpayKeySecret)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'CONFIG_ERROR', 'message' => 'Payment gateway not configured']
            ], 500);
        }

        $orderId = trim((string) $request->input('razorpay_order_id'));
        $paymentId = trim((string) $request->input('razorpay_payment_id'));
        $signature = trim((string) $request->input('razorpay_signature'));
        $requestedPlanId = (string) $request->input('plan_id');

        $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $razorpayKeySecret);

        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_SIGNATURE', 'message' => 'Payment verification failed. Signature mismatch.']
            ], 400);
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($owner, $orderId, $paymentId, $requestedPlanId) {
            $pendingOrder = \Illuminate\Support\Facades\DB::table('plan_upgrade_orders')
                ->where('razorpay_order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (!$pendingOrder || $pendingOrder->owner_id !== $owner->id) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'ORDER_MISMATCH', 'message' => 'Payment order does not belong to your account or was not initiated here.']
                ], 403);
            }

            if ($pendingOrder->plan_id !== $requestedPlanId) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'PLAN_MISMATCH', 'message' => 'Verified order plan does not match the requested plan.']
                ], 422);
            }

            if ($pendingOrder->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'ALREADY_PROCESSED', 'message' => 'This payment order has already been finalized.']
                ], 409);
            }

            $replayExists = \Illuminate\Support\Facades\DB::table('plan_upgrade_orders')
                ->where('razorpay_payment_id', $paymentId)
                ->exists();
            if ($replayExists) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'REPLAY_DETECTED', 'message' => 'This payment ID has already been redeemed.']
                ], 409);
            }

            $newPlan = SubscriptionPlan::find($pendingOrder->plan_id);
            if (!$newPlan) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'PLAN_NOT_FOUND', 'message' => 'Selected plan no longer exists']
                ], 404);
            }

            \Illuminate\Support\Facades\DB::table('plan_upgrade_orders')
                ->where('id', $pendingOrder->id)
                ->update([
                    'razorpay_payment_id' => $paymentId,
                    'status' => 'paid',
                    'paid_at' => now(),
                    'updated_at' => now(),
                ]);

            $oldPlanTier = $owner->plan ? $owner->plan->tier : 'FREE';
            $billingCycle = ($pendingOrder->billing_cycle ?? 'monthly') === 'half_yearly' ? 'half_yearly' : 'monthly';
            $isRenewal = $owner->plan_id === $newPlan->id
                && $owner->subscription_expires_at
                && $owner->subscription_expires_at->isFuture();
            $baseDate = $isRenewal ? $owner->subscription_expires_at->copy() : now();
            $expiresAt = $billingCycle === 'half_yearly'
                ? $baseDate->addMonths(6)
                : $baseDate->addMonth();

            $owner->plan_id = $newPlan->id;
            $owner->subscription_status = 'active';
            $owner->billing_cycle = $billingCycle;
            $owner->subscription_expires_at = $expiresAt;
            $owner->save();
            \Illuminate\Support\Facades\Cache::forget("owner_account_status_{$owner->id}");

            \Illuminate\Support\Facades\Log::info('Plan upgrade completed', [
                'owner_id' => $owner->id,
                'owner_username' => $owner->username,
                'old_plan' => $oldPlanTier,
                'new_plan' => $newPlan->tier,
                'billing_cycle' => $billingCycle,
                'expires_at' => $expiresAt->toIso8601String(),
                'razorpay_payment_id' => $paymentId,
                'razorpay_order_id' => $orderId,
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'message' => ($isRenewal ? 'Plan renewed! Active until ' : 'Payment verified! Your plan has been upgraded to ') . $newPlan->tier,
                    'plan' => $newPlan,
                    'billing_cycle' => $billingCycle,
                    'subscription_expires_at' => $expiresAt->toIso8601String(),
                    'payment_id' => $paymentId,
                ]
            ]);
        });
    }
}
