<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Owner;
use App\Models\PlatformSetting;
use App\Services\AuditService;
use App\Services\BillingCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BillController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $billType = $request->query('billType');
        $paymentStatus = $request->query('paymentStatus');
        $date = $request->query('date');
        $limit = max(1, min(200, (int) ($request->query('limit') ?: 80)));

        $query = Bill::where('owner_id', $user->id)
            ->with('payments')
            ->orderBy('created_at', 'desc');

        if ($billType && in_array($billType, ['dine_in', 'room_folio', 'takeaway'], true)) {
            $query->where('bill_type', $billType);
        }
        if ($paymentStatus && in_array($paymentStatus, ['unpaid', 'partially_paid', 'paid', 'refunded'], true)) {
            $query->where('payment_status', $paymentStatus);
        }
        if ($date) {
            $query->whereDate('created_at', $date);
        }

        $bills = $query->take($limit)->get()->map(fn (Bill $b) => $this->formatBill($b));

        return response()->json(['success' => true, 'data' => $bills]);
    }

    public function show(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $bill = Bill::where('owner_id', $user->id)->with('payments')->find($id);
        if (!$bill) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Bill not found']], 404);
        }

        return response()->json(['success' => true, 'data' => $this->formatBill($bill)]);
    }

    /**
     * Live server-side preview calculation for cashier modal (discount, coupon, tax, service charge, tip, change).
     */
    public function preview(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']], 404);
        }

        $items = $request->input('items', []);
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += max(1, (int) ($item['quantity'] ?? 1)) * max(0.0, (float) ($item['price'] ?? 0));
        }
        $roomCharges = max(0.0, (float) $request->input('roomCharges', 0));
        $servicesSubtotal = max(0.0, (float) $request->input('servicesSubtotal', 0));
        $baseSubtotal = $subtotal + $roomCharges + $servicesSubtotal;

        $discountType = $request->input('discountType');
        $discountValue = max(0.0, (float) $request->input('discountValue', 0));
        $manualDiscount = $discountType === 'percent'
            ? round($baseSubtotal * (min(100, $discountValue) / 100), 2)
            : ($discountType === 'flat' ? min($baseSubtotal, $discountValue) : 0.0);

        $couponDiscount = 0.0;
        $couponCode = null;
        $couponError = null;
        if ($request->filled('couponCode')) {
            $cRes = BillingCalculatorService::validateCoupon($owner, (string) $request->input('couponCode'), $baseSubtotal, $request->input('customerPhone'), $items);
            if ($cRes['valid']) {
                $couponDiscount = (float) $cRes['discount'];
                $couponCode = $cRes['coupon']->code;
            } else {
                $couponError = $cRes['message'];
            }
        }

        $calc = BillingCalculatorService::calculate(
            $owner,
            $items,
            $roomCharges,
            $servicesSubtotal,
            $manualDiscount,
            $couponDiscount,
            (float) $request->input('tipAmount', 0),
            (float) $request->input('advanceDeducted', 0),
            (float) $request->input('interimPaid', 0),
            (float) $request->input('amountReceived', 0)
        );
        $calc['couponCode'] = $couponCode;
        $calc['couponError'] = $couponError;

        return response()->json(['success' => true, 'data' => $calc]);
    }

    /**
     * Record a final or interim partial payment on a bill.
     */
    public function addPayment(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,razorpay,upi,card,bank_transfer',
            'reference' => 'nullable|string|max:191',
            'is_interim' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        $bill = Bill::where('owner_id', $user->id)->find($id);
        if (!$bill) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Bill not found']], 404);
        }

        $result = DB::transaction(function () use ($bill, $user, $validated) {
            $locked = Bill::lockForUpdate()->find($bill->id);
            $payment = BillPayment::create([
                'bill_id' => $locked->id,
                'owner_id' => $user->id,
                'amount' => round((float) $validated['amount'], 2),
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'] ?? null,
                'is_interim' => (bool) ($validated['is_interim'] ?? false),
                'received_by' => $user->staffId ?? $user->id,
                'notes' => $validated['notes'] ?? null,
                'paid_at' => now(),
            ]);

            $totalPaid = (float) BillPayment::where('bill_id', $locked->id)->sum('amount');
            $target = (float) $locked->grand_total + (float) $locked->tip_amount - (float) $locked->advance_deducted;
            $locked->interim_paid = round($totalPaid, 2);
            $locked->balance_due = round(max(0.0, $target - $totalPaid), 2);
            $locked->amount_received = round($totalPaid, 2);

            if ($locked->balance_due <= 0.01) {
                $locked->payment_status = 'paid';
                $locked->paid_at = now();
                $locked->received_by = $user->staffId ?? $user->id;
            } elseif ($totalPaid > 0) {
                $locked->payment_status = 'partially_paid';
            }

            $locked->save();
            return ['bill' => $locked->fresh('payments'), 'payment' => $payment];
        });

        AuditService::log(
            'bill.payment_recorded',
            $user->id,
            'bill',
            $bill->id,
            null,
            ['amount' => $validated['amount'], 'method' => $validated['payment_method'], 'is_interim' => (bool) ($validated['is_interim'] ?? false)],
            $validated['notes'] ?? null,
            $request
        );

        return response()->json([
            'success' => true,
            'data' => $this->formatBill($result['bill']),
            'message' => 'Payment recorded successfully.',
        ]);
    }

    /**
     * Apply manual discount with reason + optional manager approval threshold.
     */
    public function applyDiscount(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        $validated = $request->validate([
            'discount_type' => 'required|in:percent,flat',
            'discount_value' => 'required|numeric|min:0',
            'reason' => 'required|string|max:255',
        ]);

        $bill = Bill::where('owner_id', $user->id)->find($id);
        if (!$bill) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Bill not found']], 404);
        }

        $baseSubtotal = (float) $bill->food_subtotal + (float) $bill->room_charges + (float) $bill->services_subtotal;
        $discountAmount = $validated['discount_type'] === 'percent'
            ? round($baseSubtotal * (min(100, (float) $validated['discount_value']) / 100), 2)
            : min($baseSubtotal, round((float) $validated['discount_value'], 2));

        // Optional staff max-discount enforcement
        $isStaff = !empty($user->isStaff);
        $role = strtoupper((string) ($user->role ?? ''));
        $maxPct = (float) ($owner?->getSetting('billing.max_staff_discount_percent', 100) ?? 100);
        $effectivePct = $baseSubtotal > 0 ? (($discountAmount / $baseSubtotal) * 100) : 0;
        if ($isStaff && $role !== 'MANAGER' && $effectivePct > $maxPct) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MANAGER_APPROVAL_REQUIRED', 'message' => "Discounts above {$maxPct}% require Manager approval."],
            ], 403);
        }

        $before = ['discount_amount' => (float) $bill->discount_amount, 'grand_total' => (float) $bill->grand_total];

        $items = is_array($bill->line_items) ? $bill->line_items : [];
        $calc = BillingCalculatorService::calculate(
            $owner,
            $items,
            (float) $bill->room_charges,
            (float) $bill->services_subtotal,
            $discountAmount,
            0.0,
            (float) $bill->tip_amount,
            (float) $bill->advance_deducted,
            (float) $bill->interim_paid,
            (float) $bill->amount_received
        );

        $bill->discount_amount = $calc['discountAmount'];
        $bill->discount_reason = $validated['reason'];
        $bill->total_tax = $calc['totalTax'];
        $bill->tax_breakup = $calc['taxBreakup'];
        $bill->round_off = $calc['roundOff'];
        $bill->grand_total = $calc['grandTotal'];
        $bill->balance_due = $calc['balanceDue'];
        $bill->save();

        AuditService::log(
            'bill.discount_applied',
            $user->id,
            'bill',
            $bill->id,
            $before,
            ['discount_amount' => (float) $bill->discount_amount, 'grand_total' => (float) $bill->grand_total],
            $validated['reason'],
            $request
        );

        return response()->json([
            'success' => true,
            'data' => $this->formatBill($bill->fresh('payments')),
            'message' => 'Discount applied and logged in audit trail.',
        ]);
    }

    public function emailReceipt(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $request->validate(['email' => 'required|email|max:255']);
        $bill = Bill::where('owner_id', $user->id)->find($id);
        if (!$bill) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Bill not found']], 404);
        }

        $owner = Owner::find($user->id);
        $currency = (string) PlatformSetting::get('currency_symbol', '₹');
        $recipient = trim((string) $request->input('email'));

        $lines = "Receipt: {$bill->bill_number}\nVenue: " . ($owner?->restaurant_name ?? 'Vyora') . "\nDate: " . ($bill->created_at?->format('Y-m-d H:i') ?? '') . "\n\nItems:\n";
        foreach ((array) $bill->line_items as $li) {
            $lines .= "- {$li['quantity']}x {$li['name']} : {$currency}" . number_format(((float) $li['price']) * ((int) $li['quantity']), 2) . "\n";
        }
        $lines .= "\nSubtotal: {$currency}" . number_format((float) $bill->food_subtotal + (float) $bill->room_charges + (float) $bill->services_subtotal, 2);
        if ((float) $bill->discount_amount > 0) {
            $lines .= "\nDiscount: -{$currency}" . number_format((float) $bill->discount_amount, 2);
        }
        if ((float) $bill->total_tax > 0) {
            $lines .= "\nTax: {$currency}" . number_format((float) $bill->total_tax, 2);
        }
        $lines .= "\nGrand Total: {$currency}" . number_format((float) $bill->grand_total, 2);
        $lines .= "\nStatus: " . strtoupper($bill->payment_status) . "\n\nThank you for visiting!";

        try {
            Mail::raw($lines, function ($msg) use ($recipient, $owner, $bill) {
                $msg->to($recipient)->subject(($owner?->restaurant_name ?? 'Vyora') . " Receipt {$bill->bill_number}");
            });
            $bill->emailed = true;
            $bill->email_sent_to = $recipient;
            $bill->save();
        } catch (\Throwable $e) {
            Log::warning('Bill receipt email failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => ['code' => 'MAIL_FAILED', 'message' => 'Could not send email receipt. Check SMTP settings.']], 502);
        }

        return response()->json(['success' => true, 'message' => "Receipt emailed to {$recipient}."]);
    }

    public function markPrinted(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $bill = Bill::where('owner_id', $user->id)->find($id);
        if (!$bill) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Bill not found']], 404);
        }
        $bill->printed = true;
        $bill->save();
        return response()->json(['success' => true]);
    }

    private function formatBill(Bill $b): array
    {
        return [
            'id' => $b->id,
            'billNumber' => $b->bill_number,
            'billType' => $b->bill_type,
            'lineItems' => $b->line_items ?? [],
            'foodSubtotal' => (float) $b->food_subtotal,
            'roomCharges' => (float) $b->room_charges,
            'servicesSubtotal' => (float) $b->services_subtotal,
            'discountAmount' => (float) $b->discount_amount,
            'discountReason' => $b->discount_reason,
            'couponCode' => $b->coupon_code,
            'serviceChargeAmount' => (float) $b->service_charge_amount,
            'taxBreakup' => $b->tax_breakup,
            'totalTax' => (float) $b->total_tax,
            'roundOff' => (float) $b->round_off,
            'grandTotal' => (float) $b->grand_total,
            'advanceDeducted' => (float) $b->advance_deducted,
            'interimPaid' => (float) $b->interim_paid,
            'balanceDue' => (float) $b->balance_due,
            'paymentStatus' => $b->payment_status,
            'paymentMethod' => $b->payment_method,
            'amountReceived' => (float) $b->amount_received,
            'changeReturned' => (float) $b->change_returned,
            'tipAmount' => (float) $b->tip_amount,
            'printed' => (bool) $b->printed,
            'emailed' => (bool) $b->emailed,
            'emailSentTo' => $b->email_sent_to,
            'notes' => $b->notes,
            'paidAt' => $b->paid_at?->toISOString(),
            'createdAt' => $b->created_at?->toISOString(),
            'payments' => $b->payments->map(fn ($p) => [
                'id' => $p->id,
                'amount' => (float) $p->amount,
                'paymentMethod' => $p->payment_method,
                'reference' => $p->reference,
                'isInterim' => (bool) $p->is_interim,
                'notes' => $p->notes,
                'paidAt' => $p->paid_at?->toISOString(),
            ]),
        ];
    }
}
