<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\CashReconciliation;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CashReconciliationController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $dateStr = $request->query('date') ?: Carbon::today('Asia/Kolkata')->toDateString();

        $dayStart = Carbon::parse($dateStr, 'Asia/Kolkata')->startOfDay()->utc();
        $dayEnd = Carbon::parse($dateStr, 'Asia/Kolkata')->endOfDay()->utc();

        $bills = Bill::where('owner_id', $user->id)
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->where('payment_status', 'paid')
            ->get();

        $expectedCash = (float) $bills->where('payment_method', 'cash')->sum(fn ($b) => (float) $b->grand_total + (float) $b->tip_amount);
        $totalOnline = (float) $bills->whereIn('payment_method', ['razorpay', 'upi', 'card', 'bank_transfer'])->sum(fn ($b) => (float) $b->grand_total + (float) $b->tip_amount);
        $totalTips = (float) $bills->sum('tip_amount');
        $totalDiscounts = (float) $bills->sum('discount_amount');

        $existing = CashReconciliation::where('owner_id', $user->id)
            ->whereDate('business_date', $dateStr)
            ->first();

        $history = CashReconciliation::where('owner_id', $user->id)
            ->orderBy('business_date', 'desc')
            ->take(30)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $dateStr,
                'liveSummary' => [
                    'billsCount' => $bills->count(),
                    'expectedCash' => round($expectedCash, 2),
                    'totalOnline' => round($totalOnline, 2),
                    'totalTips' => round($totalTips, 2),
                    'totalDiscounts' => round($totalDiscounts, 2),
                ],
                'reconciliation' => $existing,
                'history' => $history,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'business_date' => 'required|date',
            'opening_float' => 'nullable|numeric|min:0',
            'counted_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $dateStr = Carbon::parse($validated['business_date'])->toDateString();
        $dayStart = Carbon::parse($dateStr, 'Asia/Kolkata')->startOfDay()->utc();
        $dayEnd = Carbon::parse($dateStr, 'Asia/Kolkata')->endOfDay()->utc();

        $bills = Bill::where('owner_id', $user->id)
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->where('payment_status', 'paid')
            ->get();

        $openingFloat = round((float) ($validated['opening_float'] ?? 0), 2);
        $expectedSalesCash = (float) $bills->where('payment_method', 'cash')->sum(fn ($b) => (float) $b->grand_total + (float) $b->tip_amount);
        $expectedCash = round($openingFloat + $expectedSalesCash, 2);
        $countedCash = round((float) $validated['counted_cash'], 2);
        $variance = round($countedCash - $expectedCash, 2);

        $recon = CashReconciliation::updateOrCreate(
            ['owner_id' => $user->id, 'business_date' => $dateStr],
            [
                'opening_float' => $openingFloat,
                'expected_cash' => $expectedCash,
                'counted_cash' => $countedCash,
                'variance' => $variance,
                'total_online' => round((float) $bills->whereIn('payment_method', ['razorpay', 'upi', 'card', 'bank_transfer'])->sum(fn ($b) => (float) $b->grand_total + (float) $b->tip_amount), 2),
                'total_tips' => round((float) $bills->sum('tip_amount'), 2),
                'total_discounts' => round((float) $bills->sum('discount_amount'), 2),
                'bills_count' => $bills->count(),
                'closed_by' => $user->staffId ?? $user->id,
                'notes' => $validated['notes'] ?? null,
                'status' => 'closed',
            ]
        );

        AuditService::log(
            'cash.reconciliation_closed',
            $user->id,
            'cash_reconciliation',
            $recon->id,
            null,
            ['date' => $dateStr, 'expected' => $expectedCash, 'counted' => $countedCash, 'variance' => $variance],
            $validated['notes'] ?? null,
            $request
        );

        return response()->json([
            'success' => true,
            'data' => $recon,
            'message' => 'Day-end cash reconciliation saved.',
        ]);
    }
}
