<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Owner;
use Illuminate\Support\Str;

class BillingCalculatorService
{
    /**
     * Validate a coupon code strictly server-side and compute discount amount.
     *
     * @param array<int, array{menuItemId?: string|null, categoryId?: string|null, lineTotal: float}> $lineItems
     * @return array{valid: bool, message?: string, coupon?: Coupon, discount?: float}
     */
    public static function validateCoupon(
        Owner $owner,
        string $rawCode,
        float $subtotal,
        ?string $customerPhone = null,
        array $lineItems = []
    ): array {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return ['valid' => false, 'message' => 'Please enter a coupon code.'];
        }

        $coupon = Coupon::where('owner_id', $owner->id)
            ->where('code', $code)
            ->first();

        if (!$coupon || !$coupon->is_active) {
            return ['valid' => false, 'message' => 'Invalid or inactive coupon code.'];
        }

        $now = now();
        if ($coupon->valid_from && $now->lt($coupon->valid_from)) {
            return ['valid' => false, 'message' => 'This coupon is not active yet.'];
        }
        if ($coupon->valid_until && $now->gt($coupon->valid_until)) {
            return ['valid' => false, 'message' => 'This coupon has expired.'];
        }

        if ($coupon->usage_limit !== null && (int) $coupon->used_count >= (int) $coupon->usage_limit) {
            return ['valid' => false, 'message' => 'This coupon has reached its usage limit.'];
        }

        if ($customerPhone && $coupon->per_user_limit !== null) {
            $usedByPhone = CouponRedemption::where('coupon_id', $coupon->id)
                ->where('customer_phone', trim($customerPhone))
                ->count();
            if ($usedByPhone >= (int) $coupon->per_user_limit) {
                return ['valid' => false, 'message' => 'You have already reached the redemption limit for this coupon.'];
            }
        }

        if ((float) $coupon->min_order_value > 0 && $subtotal < (float) $coupon->min_order_value) {
            return [
                'valid' => false,
                'message' => 'Minimum order value of ' . number_format((float) $coupon->min_order_value, 2) . ' required for this coupon.',
            ];
        }

        $eligibleTotal = $subtotal;
        if (in_array($coupon->applicable_on, ['categories', 'items'], true) && !empty($coupon->applicable_ids) && !empty($lineItems)) {
            $allowedIds = array_map('strval', $coupon->applicable_ids);
            $eligibleTotal = 0.0;
            foreach ($lineItems as $line) {
                $targetId = $coupon->applicable_on === 'categories'
                    ? (string) ($line['categoryId'] ?? '')
                    : (string) ($line['menuItemId'] ?? '');
                if ($targetId !== '' && in_array($targetId, $allowedIds, true)) {
                    $eligibleTotal += max(0.0, (float) ($line['lineTotal'] ?? 0));
                }
            }
            if ($eligibleTotal <= 0) {
                return ['valid' => false, 'message' => 'This coupon does not apply to the items in this bill.'];
            }
        }

        $discount = $coupon->discount_type === 'flat'
            ? (float) $coupon->discount_value
            : round($eligibleTotal * ((float) $coupon->discount_value / 100), 2);

        if ($coupon->max_discount_amount !== null && (float) $coupon->max_discount_amount > 0) {
            $discount = min($discount, (float) $coupon->max_discount_amount);
        }

        $discount = round(max(0.0, min($discount, $subtotal)), 2);

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
        ];
    }

    /**
     * Compute full invoice totals supporting category-wise GST, inclusive/exclusive tax,
     * CGST+SGST vs IGST, optional service charge, manual discount, coupon, tips, and round-off.
     *
     * @param array<int, array{name: string, quantity: int, price: float, taxRate?: float|null, isComplimentary?: bool, discount?: float}> $items
     * @return array<string, mixed>
     */
    public static function calculate(
        Owner $owner,
        array $items,
        float $roomCharges = 0.0,
        float $servicesSubtotal = 0.0,
        float $manualDiscount = 0.0,
        float $couponDiscount = 0.0,
        float $tipAmount = 0.0,
        float $advanceDeducted = 0.0,
        float $interimPaid = 0.0,
        float $amountReceived = 0.0
    ): array {
        $defaultTaxRate = max(0.0, (float) ($owner->tax_rate ?? 0));
        $taxInclusive = (bool) $owner->getSetting('tax.inclusive', false);
        $taxMode = (string) $owner->getSetting('tax.mode', 'cgst_sgst'); // cgst_sgst or igst
        $serviceChargeEnabled = (bool) $owner->getSetting('tax.service_charge_enabled', false);
        $serviceChargePercent = max(0.0, (float) $owner->getSetting('tax.service_charge_percent', 0));
        $roundOffEnabled = (bool) $owner->getSetting('tax.round_off_enabled', true);

        $foodSubtotal = 0.0;
        $taxBuckets = []; // rate => taxableAmount

        foreach ($items as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $price = max(0.0, (float) ($item['price'] ?? 0));
            $lineRaw = $qty * $price;
            $isComp = !empty($item['isComplimentary']);
            $lineDisc = $isComp ? $lineRaw : min($lineRaw, max(0.0, (float) ($item['discount'] ?? 0)));
            $lineNet = max(0.0, $lineRaw - $lineDisc);
            $foodSubtotal += $lineNet;

            $rate = isset($item['taxRate']) && $item['taxRate'] !== null ? max(0.0, (float) $item['taxRate']) : $defaultTaxRate;
            $rateKey = number_format($rate, 2, '.', '');
            $taxBuckets[$rateKey] = ($taxBuckets[$rateKey] ?? 0.0) + $lineNet;
        }

        if ($roomCharges > 0) {
            $roomRate = (float) $owner->getSetting('tax.room_tax_rate', $defaultTaxRate);
            $key = number_format(max(0.0, $roomRate), 2, '.', '');
            $taxBuckets[$key] = ($taxBuckets[$key] ?? 0.0) + $roomCharges;
        }

        if ($servicesSubtotal > 0) {
            $svcRate = (float) $owner->getSetting('tax.service_tax_rate', $defaultTaxRate);
            $key = number_format(max(0.0, $svcRate), 2, '.', '');
            $taxBuckets[$key] = ($taxBuckets[$key] ?? 0.0) + $servicesSubtotal;
        }

        $grossSubtotal = round($foodSubtotal + $roomCharges + $servicesSubtotal, 2);
        $totalDiscount = round(min($grossSubtotal, max(0.0, $manualDiscount) + max(0.0, $couponDiscount)), 2);
        $discountRatio = $grossSubtotal > 0 ? (($grossSubtotal - $totalDiscount) / $grossSubtotal) : 1.0;

        $serviceCharge = $serviceChargeEnabled && $serviceChargePercent > 0
            ? round(($grossSubtotal - $totalDiscount) * ($serviceChargePercent / 100), 2)
            : 0.0;

        $totalTax = 0.0;
        $cgst = 0.0;
        $sgst = 0.0;
        $igst = 0.0;

        foreach ($taxBuckets as $rateKey => $bucketAmount) {
            $rate = (float) $rateKey;
            if ($rate <= 0 || $bucketAmount <= 0) {
                continue;
            }
            $taxable = $bucketAmount * $discountRatio;
            $bucketTax = $taxInclusive
                ? round($taxable - ($taxable / (1 + ($rate / 100))), 2)
                : round($taxable * ($rate / 100), 2);
            $totalTax += $bucketTax;

            if ($taxMode === 'igst') {
                $igst += $bucketTax;
            } else {
                $half = round($bucketTax / 2, 2);
                $cgst += $half;
                $sgst += round($bucketTax - $half, 2);
            }
        }

        $totalTax = round($totalTax, 2);
        $preRound = $taxInclusive
            ? ($grossSubtotal - $totalDiscount + $serviceCharge)
            : ($grossSubtotal - $totalDiscount + $serviceCharge + $totalTax);

        $grandTotal = ($roundOffEnabled && ($totalTax > 0 || $serviceCharge > 0))
            ? round($preRound)
            : round($preRound, 2);
        $roundOff = round($grandTotal - $preRound, 2);

        $tip = round(max(0.0, $tipAmount), 2);
        $payableWithTip = round($grandTotal + $tip, 2);
        $balanceDue = round(max(0.0, $payableWithTip - max(0.0, $advanceDeducted) - max(0.0, $interimPaid)), 2);
        $changeReturned = $amountReceived > 0 ? round(max(0.0, $amountReceived - $balanceDue), 2) : 0.0;

        return [
            'foodSubtotal' => round($foodSubtotal, 2),
            'roomCharges' => round($roomCharges, 2),
            'servicesSubtotal' => round($servicesSubtotal, 2),
            'grossSubtotal' => $grossSubtotal,
            'discountAmount' => $totalDiscount,
            'serviceChargeAmount' => $serviceCharge,
            'taxInclusive' => $taxInclusive,
            'taxMode' => $taxMode,
            'taxBreakup' => [
                'cgst' => round($cgst, 2),
                'sgst' => round($sgst, 2),
                'igst' => round($igst, 2),
            ],
            'totalTax' => $totalTax,
            'roundOff' => $roundOff,
            'grandTotal' => $grandTotal,
            'tipAmount' => $tip,
            'advanceDeducted' => round(max(0.0, $advanceDeducted), 2),
            'interimPaid' => round(max(0.0, $interimPaid), 2),
            'balanceDue' => $balanceDue,
            'amountReceived' => round(max(0.0, $amountReceived), 2),
            'changeReturned' => $changeReturned,
        ];
    }

    /**
     * Generate a clean human-readable bill number (e.g. BILL-20261226-0001).
     */
    public static function nextBillNumber(string $ownerId): string
    {
        $prefix = 'BILL-' . now()->format('Ymd') . '-';
        $count = Bill::withTrashed()
            ->where('owner_id', $ownerId)
            ->where('bill_number', 'like', $prefix . '%')
            ->count();
        $candidate = $prefix . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
        while (Bill::withTrashed()->where('bill_number', $candidate)->exists()) {
            $candidate = $prefix . strtoupper(Str::random(5));
        }
        return $candidate;
    }
}
