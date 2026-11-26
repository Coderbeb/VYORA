<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');

        $startStr = $request->query('startDate');
        $endStr = $request->query('endDate');

        try {
            $startLocal = $startStr
                ? Carbon::parse($startStr, 'Asia/Kolkata')->startOfDay()
                : Carbon::today('Asia/Kolkata')->subDays(30)->startOfDay();
            $endLocal = $endStr
                ? Carbon::parse($endStr, 'Asia/Kolkata')->endOfDay()
                : Carbon::today('Asia/Kolkata')->endOfDay();
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_DATE', 'message' => 'Invalid startDate or endDate format.']
            ], 400);
        }

        if ($startLocal->gt($endLocal)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_DATE_RANGE', 'message' => 'startDate cannot be after endDate.']
            ], 400);
        }

        $startUtc = $startLocal->copy()->utc();
        $endUtc = $endLocal->copy()->utc();

        $orders = Order::where('owner_id', $user->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->with('items')
            ->orderBy('created_at', 'asc')
            ->get();

        $totalOrders = $orders->count();
        $totalRevenue = (float) $orders->sum('total_amount');
        $averageTicketSize = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // Daily sales breakdown in Asia/Kolkata calendar dates
        $dailyMap = [];
        $temp = $startLocal->copy()->startOfDay();
        $daysDiff = $temp->diffInDays($endLocal);

        if ($daysDiff <= 90) {
            while ($temp <= $endLocal) {
                $dateStr = $temp->format('Y-m-d');
                $dailyMap[$dateStr] = 0.0;
                $temp->addDay();
            }
        }

        $itemMap = [];

        foreach ($orders as $order) {
            $dateStr = $order->created_at->copy()->timezone('Asia/Kolkata')->format('Y-m-d');
            $amount = (float) $order->total_amount;
            $dailyMap[$dateStr] = ($dailyMap[$dateStr] ?? 0.0) + $amount;

            foreach ($order->items as $item) {
                $key = $item->menu_item_name;
                $qty = $item->quantity;
                $rev = (float) $item->price * $qty;

                if (isset($itemMap[$key])) {
                    $itemMap[$key]['quantity'] += $qty;
                    $itemMap[$key]['revenue'] += $rev;
                } else {
                    $itemMap[$key] = [
                        'name' => $key,
                        'quantity' => $qty,
                        'revenue' => $rev,
                    ];
                }
            }
        }

        $dailySales = [];
        foreach ($dailyMap as $date => $rev) {
            $dailySales[] = ['date' => $date, 'revenue' => $rev];
        }
        usort($dailySales, fn($a, $b) => strcmp($a['date'], $b['date']));

        $topItems = array_values($itemMap);
        usort($topItems, fn($a, $b) => $b['quantity'] <=> $a['quantity']);
        $topItems = array_slice($topItems, 0, 10);

        return response()->json([
            'success' => true,
            'data' => [
                'metrics' => [
                    'totalOrders' => $totalOrders,
                    'totalRevenue' => $totalRevenue,
                    'averageTicketSize' => $averageTicketSize,
                ],
                'dailySales' => $dailySales,
                'topItems' => $topItems,
            ]
        ]);
    }
}
