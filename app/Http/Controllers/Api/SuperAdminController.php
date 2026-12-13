<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Owner;
use App\Models\Order;
use App\Models\Table;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\StaffMember;
use App\Models\MenuItem;
use App\Models\HotelServiceRequest;
use App\Models\SubscriptionPlan;
use App\Models\PlatformSetting;
use App\Services\SecurityService;
use App\Services\QRService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuperAdminController extends Controller
{
    public function stats(Request $request)
    {
        $daysParam = $request->query('days', '7');
        $trendDays = $daysParam === '30' ? 30 : ($daysParam === 'all' ? 14 : 7);

        $tenants = Owner::where('role', 'RESTAURANT_OWNER')->with('plan')->get();
        $totalTenants = $tenants->count();
        $totalRestaurants = $tenants->whereIn('business_type', ['RESTAURANT', 'BOTH'])->count();
        $totalHotels = $tenants->whereIn('business_type', ['HOTEL', 'BOTH'])->count();

        $paidTenants = 0;
        $freeTenants = 0;
        $suspendedTenants = 0;
        $takeawayTenants = 0;
        $showcaseTenants = 0;
        $mrr = 0.0;

        foreach ($tenants as $tenant) {
            if (($tenant->subscription_status ?? 'active') === 'suspended') {
                $suspendedTenants++;
            }
            if ($tenant->takeaway_enabled) {
                $takeawayTenants++;
            }
            if ($tenant->show_on_landing) {
                $showcaseTenants++;
            }
            $planPrice = (float) ($tenant->plan?->price ?? 0);
            if ($planPrice > 0 && ($tenant->subscription_status ?? 'active') !== 'suspended') {
                $mrr += $planPrice;
                $paidTenants++;
            } else {
                $freeTenants++;
            }
        }

        $totalOrders = Order::count();
        $activeOrders = Order::whereIn('status', ['pending', 'preparing', 'ready'])->count();
        $platformRevenue = (float) Order::where('status', 'completed')->sum('total_amount');
        $nonCancelledGmv = (float) Order::where('status', '!=', 'cancelled')->sum('total_amount');
        $activeTables = Table::where('is_active', true)->count();
        $totalTables = Table::count();
        $activeRooms = Room::count();
        $occupiedRoomsCount = Room::where('status', 'occupied')->count();
        $dirtyRoomsCount = Room::where('status', 'vacant_dirty')->count();
        $maintenanceRoomsCount = Room::where('status', 'maintenance')->count();
        $totalBookings = Booking::count();
        $activeBookingsCount = Booking::where('status', 'active')->count();
        $staffCount = StaffMember::where('is_active', true)->count();
        $menuItemsCount = MenuItem::count();
        $openServiceRequestsCount = HotelServiceRequest::whereIn('status', ['pending', 'in_progress'])->count();
        $partnerLinksCount = DB::table('hotel_partner_restaurants')->where('is_active', true)->count()
            + Owner::whereNotNull('partner_restaurant_id')->count();
        $currencySymbol = (string) PlatformSetting::get('currency_symbol', '₹');

        // Channel Breakdown (dine_in, room_service, takeaway)
        $orderMix = [];
        foreach (['dine_in', 'room_service', 'takeaway'] as $channel) {
            $orderMix[$channel] = [
                'count' => Order::where('order_type', $channel)->count(),
                'revenue' => (float) Order::where('order_type', $channel)
                    ->where('status', '!=', 'cancelled')
                    ->sum('total_amount'),
            ];
        }

        // Order Pipeline Status Breakdown
        $orderStatusBreakdown = [];
        foreach (['pending', 'preparing', 'ready', 'completed', 'cancelled'] as $st) {
            $orderStatusBreakdown[$st] = Order::where('status', $st)->count();
        }

        // Daily Orders & GMV Trend
        $startDate = Carbon::now()->subDays($trendDays - 1)->startOfDay();
        $ordersInWindow = Order::where('created_at', '>=', $startDate)
            ->get(['id', 'total_amount', 'status', 'created_at']);
        $bookingsInWindow = Booking::where('created_at', '>=', $startDate)
            ->get(['id', 'created_at']);

        $dailyTrend = [];
        for ($i = $trendDays - 1; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);
            $dayKey = $day->format('Y-m-d');
            $dayOrders = $ordersInWindow->filter(fn ($o) => $o->created_at && $o->created_at->format('Y-m-d') === $dayKey);
            $dayRev = (float) $dayOrders->where('status', '!=', 'cancelled')->sum('total_amount');
            $dayBookings = $bookingsInWindow->filter(fn ($b) => $b->created_at && $b->created_at->format('Y-m-d') === $dayKey)->count();

            $dailyTrend[] = [
                'date' => $dayKey,
                'label' => $trendDays > 10 ? $day->format('M j') : $day->format('D'),
                'orders' => $dayOrders->count(),
                'revenue' => round($dayRev, 2),
                'bookings' => $dayBookings,
            ];
        }

        // Subscription Plan Adoption & MRR Breakdown
        $planBreakdown = SubscriptionPlan::withCount([
            'owners as subscriber_count' => fn ($q) => $q->where('role', 'RESTAURANT_OWNER'),
        ])->orderBy('price', 'asc')->get()->map(function ($plan) {
            $price = (float) $plan->price;
            $subs = (int) ($plan->subscriber_count ?? 0);
            return [
                'id' => $plan->id,
                'tier' => $plan->tier,
                'business_type' => $plan->business_type,
                'price' => $price,
                'max_tables' => $plan->max_tables,
                'max_rooms' => $plan->max_rooms,
                'subscriber_count' => $subs,
                'mrr_contribution' => round($price * $subs, 2),
            ];
        })->values();

        // Top Performing Tenants Leaderboard
        $topVenues = Owner::where('role', 'RESTAURANT_OWNER')
            ->with('plan')
            ->withCount([
                'tables',
                'rooms',
                'orders',
                'hotelRoomOrders as distinct_hotel_orders_count' => function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNull('owner_id')->orWhereColumn('owner_id', '!=', 'hotel_id');
                    });
                },
            ])->get()->map(function ($owner) {
                $orderCount = (int) ($owner->orders_count ?? 0) + (int) ($owner->distinct_hotel_orders_count ?? 0);
                $rev = (float) Order::where(function ($q) use ($owner) {
                    $q->where('owner_id', $owner->id)->orWhere('hotel_id', $owner->id);
                })->where('status', '!=', 'cancelled')->sum('total_amount');

                return [
                    'id' => $owner->id,
                    'username' => $owner->username,
                    'restaurantName' => $owner->restaurant_name,
                    'businessType' => $owner->business_type ?? 'RESTAURANT',
                    'planTier' => $owner->plan?->tier ?? 'UNASSIGNED',
                    'planPrice' => (float) ($owner->plan?->price ?? 0),
                    'orders' => $orderCount,
                    'revenue' => round($rev, 2),
                    'rooms' => (int) ($owner->rooms_count ?? 0),
                    'tables' => (int) ($owner->tables_count ?? 0),
                ];
            })->sortByDesc('revenue')->take(5)->values();

        // Recent Cross-Platform Activity Stream
        $recentOrders = Order::with(['owner:id,restaurant_name,username', 'hotel:id,restaurant_name'])
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get()
            ->map(function ($o) {
                return [
                    'id' => $o->id,
                    'kind' => 'order',
                    'orderType' => $o->order_type ?? 'dine_in',
                    'status' => $o->status,
                    'amount' => (float) $o->total_amount,
                    'venueName' => $o->owner?->restaurant_name ?? 'Unknown Venue',
                    'hotelName' => $o->hotel_name ?: $o->hotel?->restaurant_name,
                    'context' => $o->order_type === 'room_service'
                        ? ('Room #' . ($o->room_number ?? '—'))
                        : ($o->order_type === 'takeaway'
                            ? ('Pickup ' . ($o->pickup_token ? '#' . $o->pickup_token : ''))
                            : ('Table #' . ($o->table_number ?? '—'))),
                    'createdAt' => $o->created_at?->toISOString(),
                ];
            });

        $recentBookings = Booking::with(['owner:id,restaurant_name', 'guest:id,full_name', 'room:id,room_number'])
            ->orderBy('created_at', 'desc')
            ->take(4)
            ->get()
            ->map(function ($b) {
                return [
                    'id' => $b->id,
                    'kind' => 'booking',
                    'orderType' => 'hotel_stay',
                    'status' => $b->status,
                    'amount' => (float) $b->room_rate,
                    'venueName' => $b->owner?->restaurant_name ?? 'Hotel',
                    'hotelName' => $b->guest?->full_name ?? 'Guest',
                    'context' => 'Room #' . ($b->room?->room_number ?? '—'),
                    'createdAt' => $b->created_at?->toISOString(),
                ];
            });

        $recentActivity = $recentOrders->concat($recentBookings)
            ->sortByDesc('createdAt')
            ->take(10)
            ->values();

        // Real Actionable Admin Insights
        $alerts = [];
        if ($suspendedTenants > 0) {
            $alerts[] = ['severity' => 'warning', 'title' => "{$suspendedTenants} suspended tenant(s)", 'detail' => 'Review suspended accounts in Tenants & Venues.', 'href' => '/superadmin/restaurants'];
        }
        $unassignedCount = $tenants->whereNull('plan_id')->count();
        if ($unassignedCount > 0) {
            $alerts[] = ['severity' => 'warning', 'title' => "{$unassignedCount} tenant(s) without a plan", 'detail' => 'Assign a subscription tier so quotas enforce cleanly.', 'href' => '/superadmin/restaurants'];
        }
        $stalePending = Order::where('status', 'pending')->where('created_at', '<', Carbon::now()->subMinutes(30))->count();
        if ($stalePending > 0) {
            $alerts[] = ['severity' => 'info', 'title' => "{$stalePending} older pending order(s)", 'detail' => 'Orders waiting over 30 minutes across kitchens.', 'href' => '/superadmin/activity'];
        }
        if ((string) PlatformSetting::get('payment_gateway_mode', 'manual') === 'manual') {
            $alerts[] = ['severity' => 'neutral', 'title' => 'Manual billing mode active', 'detail' => 'Online SaaS plan upgrades require Razorpay or Stripe keys in Settings.', 'href' => '/superadmin/settings?tab=gateways'];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'totalTenants' => $totalTenants,
                'totalRestaurants' => $totalRestaurants,
                'totalHotels' => $totalHotels,
                'paidTenants' => $paidTenants,
                'freeTenants' => $freeTenants,
                'suspendedTenants' => $suspendedTenants,
                'takeawayTenants' => $takeawayTenants,
                'showcaseTenants' => $showcaseTenants,
                'mrr' => round($mrr, 2),
                'halfYearlyPotential' => round($mrr * 6 * 0.85, 2),
                'totalOrders' => $totalOrders,
                'activeOrders' => $activeOrders,
                'platformRevenue' => $platformRevenue,
                'nonCancelledGmv' => round($nonCancelledGmv, 2),
                'activeTables' => $activeTables,
                'totalTables' => $totalTables,
                'activeRooms' => $activeRooms,
                'occupiedRoomsCount' => $occupiedRoomsCount,
                'dirtyRoomsCount' => $dirtyRoomsCount,
                'maintenanceRoomsCount' => $maintenanceRoomsCount,
                'totalBookings' => $totalBookings,
                'activeBookingsCount' => $activeBookingsCount,
                'staffCount' => $staffCount,
                'menuItemsCount' => $menuItemsCount,
                'openServiceRequestsCount' => $openServiceRequestsCount,
                'partnerLinksCount' => $partnerLinksCount,
                'currencySymbol' => $currencySymbol,
                'paymentGatewayMode' => (string) PlatformSetting::get('payment_gateway_mode', 'manual'),
                'orderMix' => $orderMix,
                'orderStatusBreakdown' => $orderStatusBreakdown,
                'dailyTrend' => $dailyTrend,
                'planBreakdown' => $planBreakdown,
                'topVenues' => $topVenues,
                'recentActivity' => $recentActivity,
                'alerts' => $alerts,
            ]
        ]);
    }

    public function restaurants(Request $request)
    {
        $type = $request->query('type');
        $search = $request->query('search');

        $query = Owner::where('role', 'RESTAURANT_OWNER')
            ->with(['plan', 'partnerRestaurant:id,restaurant_name,username', 'partnerRestaurants:id,restaurant_name,username', 'partnerHotels:id,restaurant_name,username'])
            ->withCount([
                'tables',
                'orders',
                'rooms',
                'bookings',
                'menuItems',
                'hotelRoomOrders as distinct_hotel_orders_count' => function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNull('owner_id')->orWhereColumn('owner_id', '!=', 'hotel_id');
                    });
                },
            ]);

        if ($type && in_array($type, ['RESTAURANT', 'HOTEL', 'BOTH'])) {
            $query->where('business_type', $type);
        }

        if ($status = $request->query('status')) {
            $query->where('subscription_status', $status);
        }

        if ($planId = $request->query('plan_id')) {
            $query->where('plan_id', $planId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('restaurant_name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        $restaurants = $query->orderBy('created_at', 'desc')->get();
        $staffCountsByOwner = StaffMember::selectRaw('owner_id, count(*) as c')->groupBy('owner_id')->pluck('c', 'owner_id');

        $formatted = $restaurants->map(function ($r) use ($staffCountsByOwner) {
            $r->syncSubscriptionExpiry();
            $gmv = (float) Order::where(function ($q) use ($r) {
                $q->where('owner_id', $r->id)->orWhere('hotel_id', $r->id);
            })->where('status', '!=', 'cancelled')->sum('total_amount');

            $partners = collect();
            if ($r->partnerRestaurant) {
                $partners->push($r->partnerRestaurant->restaurant_name);
            }
            foreach ($r->partnerRestaurants ?? [] as $pr) {
                $partners->push($pr->restaurant_name);
            }
            foreach ($r->partnerHotels ?? [] as $ph) {
                $partners->push($ph->restaurant_name);
            }

            return [
                'id' => $r->id,
                'username' => $r->username,
                'email' => $r->email,
                'restaurantName' => $r->restaurant_name,
                'ownerName' => $r->owner_name,
                'phone' => $r->phone,
                'address' => $r->address,
                'role' => $r->role,
                'businessType' => $r->business_type ?? 'RESTAURANT',
                'subscriptionStatus' => $r->subscription_status ?? 'active',
                'billingCycle' => $r->billing_cycle,
                'subscriptionExpiresAt' => $r->subscription_expires_at ? $r->subscription_expires_at->toIso8601String() : null,
                'showOnLanding' => (bool) $r->show_on_landing,
                'takeawayEnabled' => (bool) $r->takeaway_enabled,
                'cuisine' => $r->cuisine,
                'createdAt' => $r->created_at ? $r->created_at->toISOString() : null,
                'plan' => $r->plan,
                'partners' => $partners->unique()->values()->all(),
                'gmvRevenue' => round($gmv, 2),
                '_count' => [
                    'tables' => $r->tables_count ?? 0,
                    'orders' => ($r->orders_count ?? 0) + ($r->distinct_hotel_orders_count ?? 0),
                    'rooms' => $r->rooms_count ?? 0,
                    'bookings' => $r->bookings_count ?? 0,
                    'menuItems' => $r->menu_items_count ?? 0,
                    'staff' => (int) ($staffCountsByOwner[$r->id] ?? 0),
                ]
            ];
        });

        return response()->json(['success' => true, 'data' => $formatted]);
    }

    public function showTenant(string $id)
    {
        $owner = Owner::with([
            'plan',
            'partnerRestaurant:id,restaurant_name,username',
            'partnerRestaurants:id,restaurant_name,username',
            'partnerHotels:id,restaurant_name,username',
        ])->find($id);

        if (!$owner || $owner->role === 'SUPER_ADMIN') {
            return response()->json(['success' => false, 'error' => ['message' => 'Property/Tenant not found']], 404);
        }

        $owner->syncSubscriptionExpiry();

        $tablesTotal = Table::where('owner_id', $owner->id)->count();
        $tablesActive = Table::where('owner_id', $owner->id)->where('is_active', true)->count();
        $rooms = Room::where('owner_id', $owner->id)->get(['id', 'room_number', 'floor', 'status']);
        $roomSummary = [
            'total' => $rooms->count(),
            'vacant_clean' => $rooms->where('status', 'vacant_clean')->count(),
            'occupied' => $rooms->where('status', 'occupied')->count(),
            'vacant_dirty' => $rooms->where('status', 'vacant_dirty')->count(),
            'maintenance' => $rooms->where('status', 'maintenance')->count(),
        ];

        $staff = StaffMember::where('owner_id', $owner->id)
            ->orderBy('role')
            ->get(['id', 'name', 'username', 'role', 'is_active', 'email', 'phone']);

        $menuItemsCount = MenuItem::where('owner_id', $owner->id)->count();
        $menuAvailableCount = MenuItem::where('owner_id', $owner->id)->where('is_available', true)->count();

        $recentOrders = Order::where(function ($q) use ($owner) {
            $q->where('owner_id', $owner->id)->orWhere('hotel_id', $owner->id);
        })->orderBy('created_at', 'desc')->take(12)->get()->map(function ($o) {
            return [
                'id' => $o->id,
                'orderType' => $o->order_type ?? 'dine_in',
                'status' => $o->status,
                'paymentStatus' => $o->payment_status ?? 'pending',
                'totalAmount' => (float) $o->total_amount,
                'context' => $o->order_type === 'room_service'
                    ? ('Room #' . ($o->room_number ?? '—'))
                    : ($o->order_type === 'takeaway'
                        ? ('Pickup ' . ($o->pickup_token ? '#' . $o->pickup_token : ''))
                        : ('Table #' . ($o->table_number ?? '—'))),
                'createdAt' => $o->created_at?->toISOString(),
            ];
        });

        $recentBookings = Booking::where('owner_id', $owner->id)
            ->with(['guest:id,full_name,phone', 'room:id,room_number'])
            ->orderBy('check_in', 'desc')
            ->take(8)
            ->get()
            ->map(function ($b) {
                return [
                    'id' => $b->id,
                    'guestName' => $b->guest?->full_name ?? 'Guest',
                    'roomNumber' => $b->room?->room_number ?? '—',
                    'roomRate' => (float) $b->room_rate,
                    'status' => $b->status,
                    'checkIn' => $b->check_in?->toISOString(),
                ];
            });

        $gmv = (float) Order::where(function ($q) use ($owner) {
            $q->where('owner_id', $owner->id)->orWhere('hotel_id', $owner->id);
        })->where('status', '!=', 'cancelled')->sum('total_amount');

        $totalOrders = Order::where(function ($q) use ($owner) {
            $q->where('owner_id', $owner->id)->orWhere('hotel_id', $owner->id);
        })->count();

        $partners = collect();
        if ($owner->partnerRestaurant) {
            $partners->push(['id' => $owner->partnerRestaurant->id, 'name' => $owner->partnerRestaurant->restaurant_name, 'username' => $owner->partnerRestaurant->username]);
        }
        foreach ($owner->partnerRestaurants ?? [] as $pr) {
            $partners->push(['id' => $pr->id, 'name' => $pr->restaurant_name, 'username' => $pr->username]);
        }
        foreach ($owner->partnerHotels ?? [] as $ph) {
            $partners->push(['id' => $ph->id, 'name' => $ph->restaurant_name, 'username' => $ph->username]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'tenant' => [
                    'id' => $owner->id,
                    'username' => $owner->username,
                    'email' => $owner->email,
                    'restaurantName' => $owner->restaurant_name,
                    'ownerName' => $owner->owner_name,
                    'phone' => $owner->phone,
                    'address' => $owner->address,
                    'cuisine' => $owner->cuisine,
                    'businessType' => $owner->business_type ?? 'RESTAURANT',
                    'subscriptionStatus' => $owner->subscription_status ?? 'active',
                    'billingCycle' => $owner->billing_cycle,
                    'subscriptionExpiresAt' => $owner->subscription_expires_at ? $owner->subscription_expires_at->toIso8601String() : null,
                    'showOnLanding' => (bool) $owner->show_on_landing,
                    'takeawayEnabled' => (bool) $owner->takeaway_enabled,
                    'createdAt' => $owner->created_at?->toISOString(),
                    'plan' => $owner->plan,
                ],
                'metrics' => [
                    'gmvRevenue' => round($gmv, 2),
                    'totalOrders' => $totalOrders,
                    'tablesTotal' => $tablesTotal,
                    'tablesActive' => $tablesActive,
                    'menuItemsCount' => $menuItemsCount,
                    'menuAvailableCount' => $menuAvailableCount,
                    'rooms' => $roomSummary,
                    'bookingsCount' => Booking::where('owner_id', $owner->id)->count(),
                ],
                'partners' => $partners->unique('id')->values(),
                'staff' => $staff,
                'recentOrders' => $recentOrders,
                'recentBookings' => $recentBookings,
            ]
        ]);
    }

    /**
     * Apply a plan assignment and billing duration (monthly, half_yearly, or lifetime) to an owner.
     */
    private function applyPlanAssignment(Owner $owner, SubscriptionPlan $plan, ?string $billingCycle = 'monthly'): void
    {
        $owner->plan_id = $plan->id;

        $monthlyPrice = (float) ($plan->price ?? 0);
        $halfYearlyTotal = (float) ($plan->half_yearly_price ?? 0);
        $isPaidPlan = $monthlyPrice > 0 || $halfYearlyTotal > 0 || strtoupper((string) $plan->tier) !== 'FREE';

        if (!$isPaidPlan) {
            $owner->billing_cycle = null;
            $owner->subscription_expires_at = null;
            return;
        }

        $allowMonthly = $plan->allow_monthly !== null ? (bool) $plan->allow_monthly : true;
        $allowHalfYearly = $plan->allow_half_yearly !== null ? (bool) $plan->allow_half_yearly : true;
        $defaultCycle = $allowMonthly ? 'monthly' : ($allowHalfYearly ? 'half_yearly' : 'monthly');

        $cycle = in_array($billingCycle, ['monthly', 'half_yearly', 'lifetime'], true)
            ? $billingCycle
            : $defaultCycle;

        if ($cycle === 'monthly' && !$allowMonthly && $allowHalfYearly) {
            $cycle = 'half_yearly';
        } elseif ($cycle === 'half_yearly' && !$allowHalfYearly && $allowMonthly) {
            $cycle = 'monthly';
        }

        $owner->billing_cycle = $cycle === 'lifetime' ? null : $cycle;
        $owner->subscription_expires_at = match ($cycle) {
            'half_yearly' => now()->addMonths(6),
            'lifetime' => null,
            default => now()->addMonth(),
        };
    }

    public function createTenant(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|unique:owners,username',
            'email' => 'required|email|unique:owners,email',
            'password' => 'required|string|min:6',
            'restaurant_name' => 'required|string|max:255',
            'owner_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'cuisine' => 'nullable|string|max:100',
            'business_type' => 'required|in:RESTAURANT,HOTEL,BOTH',
            'plan_id' => 'nullable|uuid|exists:subscription_plans,id',
            'billing_cycle' => 'nullable|in:monthly,half_yearly,lifetime',
        ]);

        $bizType = $validated['business_type'];
        $planId = $validated['plan_id'] ?? null;
        $selectedPlan = $planId ? SubscriptionPlan::find($planId) : null;
        if (!$selectedPlan) {
            $planTarget = $bizType === 'BOTH' ? 'COMBO' : $bizType;
            $selectedPlan = SubscriptionPlan::where('tier', 'FREE')
                ->whereIn('business_type', [$planTarget, 'RESTAURANT'])
                ->first();
            $planId = $selectedPlan?->id;
        }

        $owner = new Owner([
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'password_hash' => SecurityService::hashPassword($validated['password']),
            'restaurant_name' => $validated['restaurant_name'],
            'owner_name' => ($validated['owner_name'] ?? '') ?: $validated['restaurant_name'],
            'phone' => $validated['phone'] ?? null,
            'cuisine' => $validated['cuisine'] ?? null,
            'business_type' => $bizType,
            'role' => 'RESTAURANT_OWNER',
            'plan_id' => $planId,
            'subscription_status' => 'active',
            'show_on_landing' => true,
            'takeaway_enabled' => $request->boolean('takeaway_enabled', false),
        ]);

        if ($selectedPlan) {
            $this->applyPlanAssignment($owner, $selectedPlan, $validated['billing_cycle'] ?? 'monthly');
        }
        $owner->save();

        $host = $request->getSchemeAndHttpHost();

        if (in_array($bizType, ['RESTAURANT', 'BOTH'])) {
            for ($i = 1; $i <= 5; $i++) {
                $orderUrl = QRService::buildTableUrl($owner->id, $i, $host);
                Table::create([
                    'owner_id' => $owner->id,
                    'table_number' => $i,
                    'qr_code_data' => $orderUrl,
                    'qr_code_image_url' => QRService::generateSvgDataUri($orderUrl),
                    'is_active' => true,
                ]);
            }
        }

        if (in_array($bizType, ['HOTEL', 'BOTH'])) {
            for ($r = 101; $r <= 105; $r++) {
                $roomUrl = QRService::buildRoomUrl($owner->id, (string) $r, $host);
                Room::create([
                    'owner_id' => $owner->id,
                    'room_number' => (string) $r,
                    'floor' => 1,
                    'status' => 'vacant_clean',
                    'qr_code_data' => $roomUrl,
                    'qr_code_image_url' => QRService::generateSvgDataUri($roomUrl),
                ]);
            }
        }

        return response()->json(['success' => true, 'data' => $owner->load('plan')], 201);
    }

    public function updateRestaurant(Request $request)
    {
        $request->validate([
            'billing_cycle' => 'nullable|in:monthly,half_yearly,lifetime',
        ]);

        $ownerId = $request->input('ownerId');
        $owner = Owner::with('plan')->find($ownerId);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['message' => 'Property/Tenant not found']], 404);
        }

        $requestedPlan = null;
        if ($request->filled('plan_id')) {
            $requestedPlan = SubscriptionPlan::find($request->input('plan_id'));
        } elseif ($request->has('tier')) {
            $tier = strtoupper(trim((string) $request->input('tier')));
            $targetBiz = ($owner->business_type === 'BOTH') ? 'COMBO' : ($owner->business_type ?? 'RESTAURANT');
            $requestedPlan = SubscriptionPlan::where('tier', $tier)->where('business_type', $targetBiz)->first()
                ?? SubscriptionPlan::where('tier', $tier)->where('business_type', 'COMBO')->first()
                ?? SubscriptionPlan::where('tier', $tier)->first();
        }

        $requestedCycle = $request->input('billing_cycle');
        $planChanged = $requestedPlan && $requestedPlan->id !== $owner->plan_id;
        $cycleProvided = $request->filled('billing_cycle');

        if ($planChanged || ($cycleProvided && ($requestedPlan || $owner->plan))) {
            $targetPlan = $requestedPlan ?? $owner->plan;
            $this->applyPlanAssignment($owner, $targetPlan, $requestedCycle ?: ($owner->billing_cycle ?: 'monthly'));
        }

        if ($request->has('business_type')) {
            $owner->business_type = $request->input('business_type');
        }

        if ($request->has('subscription_status')) {
            $owner->subscription_status = $request->input('subscription_status');
        }

        if ($request->has('showOnLanding')) {
            $owner->show_on_landing = (bool) $request->input('showOnLanding');
        }

        if ($request->has('takeawayEnabled') || $request->has('takeaway_enabled')) {
            $owner->takeaway_enabled = (bool) ($request->input('takeawayEnabled') ?? $request->input('takeaway_enabled'));
        }

        if ($request->has('restaurantName')) {
            $owner->restaurant_name = $request->input('restaurantName');
        }

        if ($request->has('ownerName')) {
            $owner->owner_name = $request->input('ownerName');
        }

        if ($request->filled('email')) {
            $newEmail = strtolower(trim((string) $request->input('email')));
            if ($newEmail !== $owner->email) {
                if (Owner::where('email', $newEmail)->where('id', '!=', $owner->id)->exists()) {
                    return response()->json(['success' => false, 'error' => ['message' => 'Email is already assigned to another tenant']], 422);
                }
                $owner->email = $newEmail;
            }
        }

        if ($request->has('address')) {
            $owner->address = $request->input('address');
        }

        if ($request->has('cuisine')) {
            $owner->cuisine = $request->input('cuisine');
        }

        if ($request->has('phone')) {
            $owner->phone = $request->input('phone');
        }

        if ($request->filled('password')) {
            $owner->password_hash = SecurityService::hashPassword($request->input('password'));
        }

        $owner->save();
        \Illuminate\Support\Facades\Cache::forget("owner_account_status_{$owner->id}");

        return response()->json(['success' => true, 'data' => $owner->load('plan')]);
    }

    public function deleteRestaurant(string $id)
    {
        $owner = Owner::find($id);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['message' => 'Property/Tenant not found']], 404);
        }

        if ($owner->role === 'SUPER_ADMIN') {
            return response()->json(['success' => false, 'error' => ['message' => 'Super Admin cannot be deleted']], 400);
        }

        $owner->delete();

        return response()->json(['success' => true, 'message' => 'Tenant successfully removed']);
    }

    // Platform Customizations & SaaS Settings
    public function getSettings(Request $request)
    {
        $defaults = [
            'platform_name' => 'Vyora',
            'tagline' => 'Unified OS for Stays & Dining',
            'support_email' => 'support@vyora.com',
            'support_phone' => '+91 98765 43210',
            'currency_symbol' => '₹',
            'currency_code' => 'INR',
            'primary_color' => '#034d37',
            'accent_color' => '#c5a880',
            'allow_self_registration' => true,
            'default_trial_days' => 14,
            'commission_percent' => 0.0,
            'pusher_app_id' => env('PUSHER_APP_ID', '2188435'),
            'pusher_app_key' => env('PUSHER_APP_KEY', '339d3e48e2eb0e402d7c'),
            'pusher_app_secret' => env('PUSHER_APP_SECRET', '45ec6635b845ee29cf72'),
            'pusher_app_cluster' => env('PUSHER_APP_CLUSTER', 'ap2'),
            'payment_gateway_mode' => 'manual', // stripe, razorpay, manual
            'stripe_public_key' => '',
            'stripe_secret_key' => '',
            'razorpay_key_id' => '',
            'razorpay_key_secret' => '',
            'terms_url' => '/terms',
            'privacy_url' => '/privacy',
        ];

        $settings = [];
        $sensitiveKeys = ['pusher_app_secret', 'stripe_secret_key', 'razorpay_key_secret'];
        foreach ($defaults as $key => $defaultVal) {
            $val = PlatformSetting::get($key, $defaultVal);
            if (in_array($key, $sensitiveKeys) && !empty($val)) {
                $val = '••••••••' . substr((string) $val, -4);
            }
            $settings[$key] = $val;
        }

        return response()->json(['success' => true, 'data' => $settings]);
    }

    public function updateSettings(Request $request)
    {
        $inputs = $request->all();

        if (isset($inputs['payment_gateway_mode']) && !in_array($inputs['payment_gateway_mode'], ['manual', 'stripe', 'razorpay'], true)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_GATEWAY_MODE', 'message' => 'Payment gateway mode must be manual, stripe, or razorpay.']
            ], 422);
        }

        $isMaskedValue = static fn (string $v): bool => $v !== '' && (str_contains($v, '•') || preg_match('/^\*{4,}/', $v) === 1);

        $existingRzpId = trim((string) PlatformSetting::get('razorpay_key_id', ''));
        $existingRzpSec = trim((string) PlatformSetting::get('razorpay_key_secret', ''));
        $effectiveRzpId = $existingRzpId;
        $effectiveRzpSec = $existingRzpSec;

        // Prevent mismatched Razorpay key_id + old key_secret on platform settings
        if (array_key_exists('razorpay_key_id', $inputs)) {
            $nextRzpId = trim((string) ($inputs['razorpay_key_id'] ?? ''));
            $nextRzpSec = trim((string) ($inputs['razorpay_key_secret'] ?? ''));

            if ($nextRzpId !== '') {
                if (!str_starts_with($nextRzpId, 'rzp_test_') && !str_starts_with($nextRzpId, 'rzp_live_')) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'INVALID_KEY_ID', 'message' => 'Platform Razorpay Key ID must start with rzp_live_ or rzp_test_.']
                    ], 422);
                }
                $secIsMasked = $isMaskedValue($nextRzpSec);
                if ($nextRzpId !== $existingRzpId && ($nextRzpSec === '' || $secIsMasked)) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'KEY_SECRET_REQUIRED', 'message' => 'When changing the platform Razorpay Key ID, please also enter the matching Key Secret.']
                    ], 422);
                }
                if (!$secIsMasked && $nextRzpSec !== '' && $nextRzpSec === $nextRzpId) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'INVALID_KEY_SECRET', 'message' => 'Platform Razorpay Key ID and Key Secret cannot be identical.']
                    ], 422);
                }
                $effectiveRzpId = $nextRzpId;
                $effectiveRzpSec = ($nextRzpSec !== '' && !$secIsMasked) ? $nextRzpSec : $existingRzpSec;
            } else {
                // Clearing key_id also clears secret
                $inputs['razorpay_key_secret'] = '';
                $effectiveRzpId = '';
                $effectiveRzpSec = '';
            }
        } elseif (array_key_exists('razorpay_key_secret', $inputs)) {
            $nextRzpSec = trim((string) ($inputs['razorpay_key_secret'] ?? ''));
            if ($nextRzpSec !== '' && !$isMaskedValue($nextRzpSec)) {
                if ($existingRzpId === '') {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'KEY_ID_REQUIRED', 'message' => 'Please enter a Platform Razorpay Key ID before saving a Key Secret.']
                    ], 422);
                }
                if ($nextRzpSec === $existingRzpId) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'INVALID_KEY_SECRET', 'message' => 'Platform Razorpay Key ID and Key Secret cannot be identical.']
                    ], 422);
                }
                $effectiveRzpSec = $nextRzpSec;
            }
        }

        if (($inputs['payment_gateway_mode'] ?? '') === 'razorpay' && ($effectiveRzpId === '' || $effectiveRzpSec === '')) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'KEY_SECRET_REQUIRED', 'message' => 'Both Platform Razorpay Key ID and Key Secret are required when Razorpay mode is enabled.']
            ], 422);
        }

        foreach ($inputs as $key => $value) {
            // Do not overwrite sensitive keys if client re-submits masked placeholder
            if (in_array($key, ['pusher_app_secret', 'stripe_secret_key', 'razorpay_key_secret'], true) && $isMaskedValue(trim((string) $value))) {
                continue;
            }
            $val = is_string($value) ? trim($value) : $value;
            $type = is_bool($val) ? 'boolean' : (is_numeric($val) ? 'number' : (is_array($val) ? 'json' : 'string'));
            PlatformSetting::set($key, $val, 'general', $type);
        }

        return response()->json(['success' => true, 'message' => 'Platform customizations saved successfully']);
    }

    // Subscription Plans CRUD
    public function getPlans(Request $request)
    {
        $plans = SubscriptionPlan::withCount([
            'owners as subscriber_count' => fn ($q) => $q->where('role', 'RESTAURANT_OWNER'),
        ])->orderBy('price', 'asc')->get();
        return response()->json(['success' => true, 'data' => $plans]);
    }

    public function savePlan(Request $request)
    {
        $request->validate([
            'id' => 'nullable|uuid',
            'tier' => 'required|string|max:50',
            'business_type' => 'required|in:RESTAURANT,HOTEL,COMBO',
            'price' => 'nullable|numeric|min:0',
            'half_yearly_price' => 'nullable|numeric|min:0',
            'allow_monthly' => 'nullable|boolean',
            'allow_half_yearly' => 'nullable|boolean',
            'max_tables' => 'required|integer|min:0',
            'max_rooms' => 'required|integer|min:0',
        ]);

        $id = $request->input('id');
        $tier = strtoupper(trim($request->input('tier')));
        $businessType = $request->input('business_type', 'RESTAURANT');
        $allowMonthly = $request->has('allow_monthly') ? $request->boolean('allow_monthly') : true;
        $allowHalfYearly = $request->has('allow_half_yearly') ? $request->boolean('allow_half_yearly') : true;

        if (!$allowMonthly && !$allowHalfYearly) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NO_BILLING_CYCLE', 'message' => 'Select at least one billing cycle (Monthly or Half-Yearly).'],
            ], 422);
        }

        $price = round((float) ($request->input('price', 0) ?? 0), 2);
        $halfYearlyPrice = $allowHalfYearly
            ? ($request->filled('half_yearly_price') && $request->input('half_yearly_price') !== null
                ? round((float) $request->input('half_yearly_price'), 2)
                : round($price * 6 * 0.85, 2))
            : null;
        $maxTables = (int) $request->input('max_tables', 5);
        $maxRooms = (int) $request->input('max_rooms', 0);
        $features = $request->input('features', []);

        if (is_string($features)) {
            $features = array_filter(array_map('trim', explode("\n", $features)));
        }

        // Auto-sync table/room quota text inside feature descriptions
        $features = array_values(array_map(function ($line) use ($maxTables, $maxRooms) {
            $line = trim((string) $line);
            $tablesText = $maxTables > 0 ? "Up to {$maxTables} tables" : "Unlimited tables";
            $roomsText = $maxRooms > 0 ? "Up to {$maxRooms} rooms" : "Unlimited rooms";
            $roomsShort = $maxRooms > 0 ? "{$maxRooms} rooms" : "Unlimited rooms";

            $line = preg_replace('/(?:Up to \d+|Unlimited)\s+tables?\s*&\s*(?:\d+|Unlimited)\s+rooms?/i', "{$tablesText} & {$roomsShort}", $line);
            $line = preg_replace('/\b(?:Up to \d+|Unlimited)\s+tables?\b/i', $tablesText, $line);
            $line = preg_replace('/\b(?:Up to \d+|Unlimited)\s+rooms?\b/i', $roomsText, $line);
            return $line;
        }, is_array($features) ? $features : []));

        $payload = [
            'tier' => $tier,
            'business_type' => $businessType,
            'price' => $price,
            'half_yearly_price' => $halfYearlyPrice,
            'allow_monthly' => $allowMonthly,
            'allow_half_yearly' => $allowHalfYearly,
            'max_tables' => $maxTables,
            'max_rooms' => $maxRooms,
            'features' => $features,
        ];

        if ($id) {
            $plan = SubscriptionPlan::find($id);
            if (!$plan) {
                return response()->json(['success' => false, 'error' => ['message' => 'Plan not found']], 404);
            }
            $plan->update($payload);
        } else {
            $plan = SubscriptionPlan::create($payload);
        }

        return response()->json(['success' => true, 'data' => $plan->fresh()]);
    }

    public function deletePlan(string $id)
    {
        $plan = SubscriptionPlan::find($id);
        if (!$plan) {
            return response()->json(['success' => false, 'error' => ['message' => 'Plan not found']], 404);
        }

        $plan->delete();
        return response()->json(['success' => true, 'message' => 'Plan deleted']);
    }

    public function activity(Request $request)
    {
        $channel = $request->query('channel');
        $status = $request->query('status');
        $ownerId = $request->query('owner_id');
        $search = trim((string) $request->query('q', ''));
        $currencySymbol = (string) PlatformSetting::get('currency_symbol', '₹');

        $ordersQuery = Order::with(['owner:id,restaurant_name,username,business_type', 'hotel:id,restaurant_name,username'])
            ->withCount('items');

        if ($channel && in_array($channel, ['dine_in', 'room_service', 'takeaway'])) {
            $ordersQuery->where('order_type', $channel);
        }
        if ($status && in_array($status, ['pending', 'preparing', 'ready', 'completed', 'cancelled'])) {
            $ordersQuery->where('status', $status);
        }
        if ($ownerId) {
            $ordersQuery->where(function ($q) use ($ownerId) {
                $q->where('owner_id', $ownerId)->orWhere('hotel_id', $ownerId);
            });
        }
        if ($search !== '') {
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('hotel_name', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('pickup_token', 'like', "%{$search}%")
                    ->orWhere('room_number', 'like', "%{$search}%")
                    ->orWhereHas('owner', function ($oq) use ($search) {
                        $oq->where('restaurant_name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $ordersQuery->orderBy('created_at', 'desc')->take(80)->get()->map(function ($o) {
            return [
                'id' => $o->id,
                'orderType' => $o->order_type ?? 'dine_in',
                'status' => $o->status,
                'paymentMethod' => $o->payment_method ?? 'cash',
                'paymentStatus' => $o->payment_status ?? 'pending',
                'totalAmount' => (float) $o->total_amount,
                'itemsCount' => (int) ($o->items_count ?? 0),
                'ownerId' => $o->owner_id,
                'ownerName' => $o->owner?->restaurant_name ?? 'Unknown Venue',
                'ownerUsername' => $o->owner?->username ?? '',
                'hotelId' => $o->hotel_id,
                'hotelName' => $o->hotel_name ?: $o->hotel?->restaurant_name,
                'tableNumber' => $o->table_number,
                'roomNumber' => $o->room_number,
                'pickupToken' => $o->pickup_token,
                'customerName' => $o->customer_name,
                'createdAt' => $o->created_at?->toISOString(),
            ];
        });

        $bookings = Booking::with(['owner:id,restaurant_name,username', 'guest:id,full_name,phone', 'room:id,room_number,floor'])
            ->orderBy('check_in', 'desc')
            ->take(40)
            ->get()
            ->map(function ($b) {
                return [
                    'id' => $b->id,
                    'hotelId' => $b->owner_id,
                    'hotelName' => $b->owner?->restaurant_name ?? 'Hotel',
                    'guestName' => $b->guest?->full_name ?? 'Guest',
                    'guestPhone' => $b->guest?->phone ?? '',
                    'roomNumber' => $b->room?->room_number ?? '—',
                    'floor' => $b->room?->floor ?? 1,
                    'roomRate' => (float) $b->room_rate,
                    'advanceDeposit' => (float) $b->advance_deposit,
                    'status' => $b->status,
                    'checkIn' => $b->check_in?->toISOString(),
                    'expectedCheckOut' => $b->expected_check_out?->toISOString(),
                    'checkOut' => $b->check_out?->toISOString(),
                ];
            });

        $services = HotelServiceRequest::with(['owner:id,restaurant_name,username', 'room:id,room_number'])
            ->orderBy('created_at', 'desc')
            ->take(40)
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'hotelId' => $s->owner_id,
                    'hotelName' => $s->owner?->restaurant_name ?? 'Hotel',
                    'roomNumber' => $s->room?->room_number ?? '—',
                    'serviceName' => $s->service_name,
                    'category' => $s->category,
                    'status' => $s->status,
                    'notes' => $s->notes,
                    'createdAt' => $s->created_at?->toISOString(),
                ];
            });

        // Partner Network (Many-to-Many + direct partner_restaurant_id)
        $pivotLinks = DB::table('hotel_partner_restaurants')
            ->orderBy('created_at', 'desc')
            ->get();
        $ownerMap = Owner::where('role', 'RESTAURANT_OWNER')
            ->get(['id', 'restaurant_name', 'username', 'business_type', 'cuisine'])
            ->keyBy('id');

        $partners = collect();
        foreach ($pivotLinks as $link) {
            $hotel = $ownerMap->get($link->hotel_id);
            $rest = $ownerMap->get($link->restaurant_id);
            if ($hotel && $rest) {
                $partners->push([
                    'key' => $hotel->id . ':' . $rest->id,
                    'hotelId' => $hotel->id,
                    'hotelName' => $hotel->restaurant_name,
                    'hotelUsername' => $hotel->username,
                    'restaurantId' => $rest->id,
                    'restaurantName' => $rest->restaurant_name,
                    'restaurantUsername' => $rest->username,
                    'restaurantCuisine' => $rest->cuisine ?? 'Dining',
                    'isActive' => (bool) $link->is_active,
                    'linkedAt' => $link->created_at,
                ]);
            }
        }
        foreach ($ownerMap as $maybeHotel) {
            if ($maybeHotel->partner_restaurant_id) {
                // Handled below via explicit query if needed
            }
        }
        $directHotels = Owner::whereNotNull('partner_restaurant_id')->get(['id', 'restaurant_name', 'username', 'partner_restaurant_id', 'updated_at']);
        foreach ($directHotels as $h) {
            $r = $ownerMap->get($h->partner_restaurant_id);
            if ($r) {
                $key = $h->id . ':' . $r->id;
                if (!$partners->contains('key', $key)) {
                    $partners->push([
                        'key' => $key,
                        'hotelId' => $h->id,
                        'hotelName' => $h->restaurant_name,
                        'hotelUsername' => $h->username,
                        'restaurantId' => $r->id,
                        'restaurantName' => $r->restaurant_name,
                        'restaurantUsername' => $r->username,
                        'restaurantCuisine' => $r->cuisine ?? 'Dining',
                        'isActive' => true,
                        'linkedAt' => $h->updated_at?->toISOString(),
                    ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'currencySymbol' => $currencySymbol,
                'summary' => [
                    'ordersCount' => Order::count(),
                    'activeQueue' => Order::whereIn('status', ['pending', 'preparing', 'ready'])->count(),
                    'activeStays' => Booking::where('status', 'active')->count(),
                    'openTickets' => HotelServiceRequest::whereIn('status', ['pending', 'in_progress'])->count(),
                    'partnerLinks' => $partners->where('isActive', true)->count(),
                ],
                'orders' => $orders,
                'bookings' => $bookings,
                'services' => $services,
                'partners' => $partners->values(),
            ]
        ]);
    }

    public function health(Request $request)
    {
        $dbConnection = config('database.default', 'sqlite');
        $dbPath = config('database.connections.sqlite.database');
        $dbSizeBytes = ($dbConnection === 'sqlite' && is_string($dbPath) && file_exists($dbPath))
            ? filesize($dbPath)
            : null;

        $uploadsPath = public_path('uploads');
        $uploadsWritable = is_dir($uploadsPath) ? is_writable($uploadsPath) : is_writable(public_path());

        $pusherKey = PlatformSetting::get('pusher_app_key', env('PUSHER_APP_KEY', ''));
        $pusherId = PlatformSetting::get('pusher_app_id', env('PUSHER_APP_ID', ''));
        $pusherCluster = PlatformSetting::get('pusher_app_cluster', env('PUSHER_APP_CLUSTER', 'ap2'));

        $gatewayMode = (string) PlatformSetting::get('payment_gateway_mode', 'manual');
        $gatewayConfigured = match ($gatewayMode) {
            'razorpay' => !empty(PlatformSetting::get('razorpay_key_id')) && !empty(PlatformSetting::get('razorpay_key_secret')),
            'stripe' => !empty(PlatformSetting::get('stripe_public_key')) && !empty(PlatformSetting::get('stripe_secret_key')),
            default => true,
        };

        return response()->json([
            'success' => true,
            'data' => [
                'phpVersion' => PHP_VERSION,
                'laravelVersion' => app()->version(),
                'appEnv' => config('app.env'),
                'dbDriver' => $dbConnection,
                'dbSizeBytes' => $dbSizeBytes,
                'uploadsWritable' => $uploadsWritable,
                'pusherConfigured' => !empty($pusherKey) && !empty($pusherId),
                'pusherCluster' => (string) $pusherCluster,
                'gatewayMode' => $gatewayMode,
                'gatewayConfigured' => $gatewayConfigured,
                'tables' => [
                    'owners' => Owner::count(),
                    'subscription_plans' => SubscriptionPlan::count(),
                    'orders' => Order::count(),
                    'bookings' => Booking::count(),
                    'rooms' => Room::count(),
                    'tables' => Table::count(),
                    'guests' => Guest::count(),
                    'staff_members' => StaffMember::count(),
                    'menu_items' => MenuItem::count(),
                    'hotel_service_requests' => HotelServiceRequest::count(),
                    'platform_settings' => PlatformSetting::count(),
                ],
                'serverTime' => Carbon::now()->toIso8601String(),
            ]
        ]);
    }
}
