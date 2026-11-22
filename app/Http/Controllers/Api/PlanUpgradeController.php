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
        ]);

        $user = $request->attributes->get('auth_user');
        $owner = Owner::with('plan')->find($user->id);

        if (!$owner) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_FOUND', 'message' => 'Owner not found']
            ], 404);
        }

        $newPlan = SubscriptionPlan::find($request->input('plan_id'));

        if (!$newPlan) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'PLAN_NOT_FOUND', 'message' => 'Selected plan not found']
            ], 404);
        }

        // Don't allow "upgrading" to same plan
        if ($owner->plan_id === $newPlan->id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'SAME_PLAN', 'message' => 'You are already on this plan']
            ], 400);
        }

        // If the plan is FREE (price = 0), just upgrade directly without payment
        if ((float) $newPlan->price <= 0) {
            $owner->plan_id = $newPlan->id;
            $owner->subscription_status = 'active';
            $owner->save();

            return response()->json([
                'success' => true,
                'data' => [
                    'free_upgrade' => true,
                    'message' => 'Switched to ' . $newPlan->tier . ' plan successfully',
                    'plan' => $newPlan,
                ]
            ]);
        }

        // Load Razorpay credentials from platform settings
        $razorpayKeyId = PlatformSetting::get('razorpay_key_id', '');
        $razorpayKeySecret = PlatformSetting::get('razorpay_key_secret', '');
        $gatewayMode = PlatformSetting::get('payment_gateway_mode', 'manual');

        if ($gatewayMode !== 'razorpay' || empty($razorpayKeyId) || empty($razorpayKeySecret)) {
            // Manual mode — just upgrade directly (admin-managed billing)
            $owner->plan_id = $newPlan->id;
            $owner->subscription_status = 'active';
            $owner->save();

            return response()->json([
                'success' => true,
                'data' => [
                    'free_upgrade' => true,
                    'message' => 'Plan upgraded to ' . $newPlan->tier . '. Payment will be collected offline by platform admin.',
                    'plan' => $newPlan,
                ]
            ]);
        }

        // Create Razorpay Order via API
        $amountInPaise = (int) round($newPlan->price * 100);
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

            return response()->json([
                'success' => true,
                'data' => [
                    'razorpay_order_id' => $rzpOrder['id'],
                    'razorpay_key_id' => $razorpayKeyId,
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
     * Verifies Razorpay payment signature and upgrades the plan.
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

        // Verify signature: HMAC-SHA256 of "order_id|payment_id" using key_secret
        $orderId = $request->input('razorpay_order_id');
        $paymentId = $request->input('razorpay_payment_id');
        $signature = $request->input('razorpay_signature');

        $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $razorpayKeySecret);

        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_SIGNATURE', 'message' => 'Payment verification failed. Signature mismatch.']
            ], 400);
        }

        // Payment verified — upgrade the plan
        $newPlan = SubscriptionPlan::find($request->input('plan_id'));

        if (!$newPlan) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'PLAN_NOT_FOUND', 'message' => 'Selected plan no longer exists']
            ], 404);
        }

        $oldPlanTier = $owner->plan ? $owner->plan->tier : 'FREE';

        $owner->plan_id = $newPlan->id;
        $owner->subscription_status = 'active';
        $owner->save();

        \Illuminate\Support\Facades\Log::info('Plan upgrade completed', [
            'owner_id' => $owner->id,
            'owner_username' => $owner->username,
            'old_plan' => $oldPlanTier,
            'new_plan' => $newPlan->tier,
            'razorpay_payment_id' => $paymentId,
            'razorpay_order_id' => $orderId,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'message' => 'Payment verified! Your plan has been upgraded to ' . $newPlan->tier,
                'plan' => $newPlan,
                'payment_id' => $paymentId,
            ]
        ]);
    }
}
