<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Owner;
use App\Services\AuditService;
use App\Services\BillingCalculatorService;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $coupons = Coupon::where('owner_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn (Coupon $c) => [
                'id' => $c->id,
                'code' => $c->code,
                'description' => $c->description,
                'discountType' => $c->discount_type,
                'discountValue' => (float) $c->discount_value,
                'minOrderValue' => (float) $c->min_order_value,
                'maxDiscountAmount' => $c->max_discount_amount !== null ? (float) $c->max_discount_amount : null,
                'validFrom' => $c->valid_from?->toISOString(),
                'validUntil' => $c->valid_until?->toISOString(),
                'usageLimit' => $c->usage_limit,
                'usedCount' => (int) $c->used_count,
                'perUserLimit' => $c->per_user_limit,
                'applicableOn' => $c->applicable_on,
                'applicableIds' => $c->applicable_ids ?? [],
                'isActive' => (bool) $c->is_active,
            ]);

        return response()->json(['success' => true, 'data' => $coupons]);
    }

    public function store(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
            'discount_type' => 'required|in:percent,flat',
            'discount_value' => 'required|numeric|min:0.01',
            'min_order_value' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date',
            'usage_limit' => 'nullable|integer|min:1',
            'per_user_limit' => 'nullable|integer|min:1',
            'applicable_on' => 'nullable|in:all,categories,items',
            'applicable_ids' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $code = strtoupper(preg_replace('/\s+/', '', $validated['code']));
        if ($validated['discount_type'] === 'percent' && (float) $validated['discount_value'] > 100) {
            return response()->json(['success' => false, 'error' => ['code' => 'INVALID_PERCENT', 'message' => 'Percentage discount cannot exceed 100%.']], 422);
        }

        if (Coupon::where('owner_id', $user->id)->where('code', $code)->exists()) {
            return response()->json(['success' => false, 'error' => ['code' => 'DUPLICATE', 'message' => "Coupon code '{$code}' already exists."]], 409);
        }

        $coupon = Coupon::create([
            'owner_id' => $user->id,
            'code' => $code,
            'description' => $validated['description'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_value' => $validated['min_order_value'] ?? 0,
            'max_discount_amount' => $validated['max_discount_amount'] ?? null,
            'valid_from' => $validated['valid_from'] ?? null,
            'valid_until' => $validated['valid_until'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'per_user_limit' => $validated['per_user_limit'] ?? null,
            'applicable_on' => $validated['applicable_on'] ?? 'all',
            'applicable_ids' => $validated['applicable_ids'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        AuditService::log('coupon.created', $user->id, 'coupon', $coupon->id, null, ['code' => $code, 'type' => $coupon->discount_type, 'value' => $coupon->discount_value], null, $request);

        return response()->json(['success' => true, 'data' => $coupon, 'message' => "Coupon {$code} created."], 201);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $coupon = Coupon::where('owner_id', $user->id)->where('id', $id)->first();
        if (!$coupon) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Coupon not found']], 404);
        }

        $validated = $request->validate([
            'description' => 'nullable|string|max:255',
            'discount_type' => 'sometimes|in:percent,flat',
            'discount_value' => 'sometimes|numeric|min:0.01',
            'min_order_value' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date',
            'usage_limit' => 'nullable|integer|min:1',
            'per_user_limit' => 'nullable|integer|min:1',
            'is_active' => 'sometimes|boolean',
        ]);

        $coupon->fill($validated);
        $coupon->save();

        AuditService::log('coupon.updated', $user->id, 'coupon', $coupon->id, null, $validated, null, $request);

        return response()->json(['success' => true, 'data' => $coupon, 'message' => 'Coupon updated.']);
    }

    public function destroy(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $coupon = Coupon::where('owner_id', $user->id)->where('id', $id)->first();
        if (!$coupon) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Coupon not found']], 404);
        }

        $coupon->delete();
        AuditService::log('coupon.deleted', $user->id, 'coupon', $coupon->id, null, ['code' => $coupon->code], null, $request);

        return response()->json(['success' => true, 'message' => 'Coupon removed.']);
    }

    /**
     * Public coupon preview/validation for guest cart & cashier terminal.
     */
    public function validateCode(Request $request)
    {
        $validated = $request->validate([
            'ownerId' => 'required|string',
            'code' => 'required|string|max:50',
            'subtotal' => 'required|numeric|min:0',
            'customerPhone' => 'nullable|string|max:50',
            'items' => 'nullable|array',
        ]);

        $owner = Owner::where('id', $validated['ownerId'])
            ->orWhere('username', $validated['ownerId'])
            ->orWhere('slug', $validated['ownerId'])
            ->first();

        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']], 404);
        }

        $result = BillingCalculatorService::validateCoupon(
            $owner,
            $validated['code'],
            (float) $validated['subtotal'],
            $validated['customerPhone'] ?? null,
            $validated['items'] ?? []
        );

        if (!$result['valid']) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_COUPON', 'message' => $result['message'] ?? 'Invalid coupon'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'code' => $result['coupon']->code,
                'discountType' => $result['coupon']->discount_type,
                'discountValue' => (float) $result['coupon']->discount_value,
                'discountAmount' => (float) $result['discount'],
                'description' => $result['coupon']->description,
            ],
        ]);
    }
}
