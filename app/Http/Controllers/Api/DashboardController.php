<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\Table;
use App\Models\Room;
use App\Models\TableServiceRequest;
use App\Models\HotelServiceRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $todayStartUtc = Carbon::today('Asia/Kolkata')->utc();

        $userMatch = function($q) use ($user) {
            $q->where('owner_id', $user->id)
              ->orWhere('hotel_id', $user->id);
        };

        $totalOrders = Order::where($userMatch)
            ->where('status', '!=', 'pending_payment')
            ->count();
        $todayOrders = Order::where($userMatch)
            ->where('status', '!=', 'pending_payment')
            ->where('created_at', '>=', $todayStartUtc)
            ->count();

        $todayRevenue = (float) Order::where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhere(function ($sub) use ($user) {
                      $sub->where('hotel_id', $user->id)
                          ->where('billing_type', 'folio');
                  });
            })
            ->whereNotIn('status', ['cancelled', 'pending_payment'])
            ->where('created_at', '>=', $todayStartUtc)
            ->sum('total_amount');

        $pendingOrders = Order::where($userMatch)
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->count();

        $menuItems = MenuItem::where('owner_id', $user->id)->count();
        $tables = Table::where('owner_id', $user->id)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'totalOrders' => $totalOrders,
                'todayOrders' => $todayOrders,
                'todayRevenue' => $todayRevenue,
                'pendingOrders' => $pendingOrders,
                'menuItems' => $menuItems,
                'tables' => $tables,
            ]
        ]);
    }

    /**
     * Lightweight active-status indicator counts for the Restaurant & Hotel sidebar.
     */
    public function sidebarStatus(Request $request)
    {
        $user = $request->attributes->get('auth_user');

        $pendingOrders = Order::where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhere('hotel_id', $user->id);
            })
            ->where('status', 'pending')
            ->count();

        $pendingTableCalls = TableServiceRequest::where('owner_id', $user->id)
            ->where('status', 'pending')
            ->count();

        // KDS active cooking queue: in 'preparing' or incoming paid 'takeaway' not yet marked 'ready'
        $kdsActive = Order::where('owner_id', $user->id)
            ->where(function ($q) {
                $q->where('status', 'preparing')
                  ->orWhere(function ($sub) {
                      $sub->where('status', 'pending')
                          ->where('order_type', 'takeaway');
                  });
            })
            ->count();

        // Table Billing active/unsettled dine-in tables (excludes takeaway and room_service)
        $unsettledTables = DB::table('tables')
            ->where('tables.owner_id', $user->id)
            ->where('tables.is_active', true)
            ->where('tables.table_number', '>', 0)
            ->whereExists(function ($q) use ($user) {
                $q->select(DB::raw(1))
                    ->from('orders')
                    ->where('orders.owner_id', $user->id)
                    ->whereColumn('orders.table_number', 'tables.table_number')
                    ->whereColumn('orders.created_at', '>', 'tables.updated_at')
                    ->where(function ($oq) {
                        $oq->where('orders.order_type', 'dine_in')
                           ->orWhereNull('orders.order_type');
                    })
                    ->whereNotIn('orders.status', ['cancelled', 'pending_payment']);
            })
            ->count();

        $dirtyRooms = Room::where('owner_id', $user->id)
            ->where('status', 'vacant_dirty')
            ->count();

        $pendingServices = HotelServiceRequest::where('owner_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        $ownerModel = \App\Models\Owner::find($user->id);
        $pendingHotelReqs = $ownerModel ? $ownerModel->pendingHotelRequestsCount() : 0;
        $activeConnectedHotels = $ownerModel ? $ownerModel->activeConnectedHotelsCount() : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'liveOrdersPending' => ($pendingOrders > 0 || $pendingTableCalls > 0),
                'kdsActive' => $kdsActive > 0,
                'tableBillingActive' => $unsettledTables > 0,
                'hotelRoomsDirty' => $dirtyRooms > 0,
                'hotelServicesPending' => $pendingServices > 0,
                'pendingHotelRequestsCount' => $pendingHotelReqs,
                'activeConnectedHotelsCount' => $activeConnectedHotels,
                'counts' => [
                    'pendingOrders' => $pendingOrders,
                    'pendingTableCalls' => $pendingTableCalls,
                    'kdsActive' => $kdsActive,
                    'unsettledTables' => $unsettledTables,
                    'dirtyRooms' => $dirtyRooms,
                    'pendingServices' => $pendingServices,
                    'pendingHotelRequests' => $pendingHotelReqs,
                    'activeConnectedHotels' => $activeConnectedHotels,
                ],
            ],
        ]);
    }
}
