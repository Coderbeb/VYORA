<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Owner;
use App\Models\Table;
use App\Models\Room;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\PlatformSetting;
use App\Models\SubscriptionPlan;
use App\Models\HotelServiceRequest;
use Carbon\Carbon;

class WebController extends Controller
{
    public function landing()
    {
        $settings = [
            'platform_name' => (string) PlatformSetting::get('platform_name', 'Vyora'),
            'tagline' => (string) PlatformSetting::get('tagline', 'All-in-One Hotel & Restaurant Software'),
            'support_email' => (string) PlatformSetting::get('support_email', 'support@vyora.com'),
            'support_phone' => (string) PlatformSetting::get('support_phone', '+91 98765 43210'),
            'currency_symbol' => (string) PlatformSetting::get('currency_symbol', '₹'),
            'currency_code' => (string) PlatformSetting::get('currency_code', 'INR'),
            'commission_percent' => (float) PlatformSetting::get('commission_percent', 0),
            'default_trial_days' => (int) PlatformSetting::get('default_trial_days', 14),
            'allow_self_registration' => (bool) PlatformSetting::get('allow_self_registration', true),
        ];

        $featuredVenues = Owner::where('role', '!=', 'SUPER_ADMIN')
            ->where('show_on_landing', true)
            ->where('subscription_status', '!=', 'suspended')
            ->orderBy('created_at', 'asc')
            ->get(['id', 'username', 'restaurant_name', 'business_type', 'cuisine', 'logo_url', 'takeaway_enabled']);

        // Showcase Hotel for Hero Dashboard Preview (strictly opt-in via show_on_landing)
        $showcaseHotel = Owner::where('role', '!=', 'SUPER_ADMIN')
            ->whereIn('business_type', ['HOTEL', 'BOTH'])
            ->where('show_on_landing', true)
            ->where('subscription_status', '!=', 'suspended')
            ->with(['rooms.category', 'rooms.activeBooking', 'partnerRestaurant', 'partnerRestaurants'])
            ->first();

        $hotelRooms = $showcaseHotel ? $showcaseHotel->rooms : collect();
        $totalShowcaseRooms = $hotelRooms->count();
        $occupiedShowcaseRooms = $hotelRooms->where('status', 'occupied')->count();
        $occupancyPercent = $totalShowcaseRooms > 0
            ? (int) round(($occupiedShowcaseRooms / $totalShowcaseRooms) * 100)
            : 0;

        // Pick 3 representative rooms (prioritize occupied, cleaning/maintenance, and clean available)
        $pickedRooms = collect();
        foreach (['occupied', 'vacant_dirty', 'vacant_clean', 'maintenance'] as $statusPriority) {
            $match = $hotelRooms->first(fn($r) => $r->status === $statusPriority && !$pickedRooms->contains('id', $r->id));
            if ($match && $pickedRooms->count() < 3) {
                $pickedRooms->push($match);
            }
        }
        foreach ($hotelRooms->sortBy('room_number') as $room) {
            if ($pickedRooms->count() >= 3) {
                break;
            }
            if (!$pickedRooms->contains('id', $room->id)) {
                $pickedRooms->push($room);
            }
        }

        $currency = $settings['currency_symbol'];
        $previewRooms = $pickedRooms->map(function ($room) use ($currency) {
            $rate = $room->activeBooking?->room_rate ?? $room->category?->base_price ?? 0;
            $formattedRate = $rate > 0 ? $currency . number_format((float) $rate, 0) : ($room->category?->name ?? 'Standard');
            return match ($room->status) {
                'occupied' => [
                    'number' => $room->room_number,
                    'status' => 'occupied',
                    'label' => 'Occupied',
                    'sub' => $formattedRate,
                ],
                'vacant_dirty' => [
                    'number' => $room->room_number,
                    'status' => 'cleaning',
                    'label' => 'Cleaning',
                    'sub' => 'In Progress',
                ],
                'maintenance' => [
                    'number' => $room->room_number,
                    'status' => 'maintenance',
                    'label' => 'Maintenance',
                    'sub' => 'On Hold',
                ],
                default => [
                    'number' => $room->room_number,
                    'status' => 'available',
                    'label' => 'Available',
                    'sub' => 'Clean & Ready',
                ],
            };
        })->values();

        // Live Platform & Operations Metrics (exclude unpaid pending_payment ghosts)
        $todayStartUtc = Carbon::today('Asia/Kolkata')->utc();
        $activeOrdersCount = Order::whereIn('status', ['pending', 'preparing', 'ready'])->count();
        $totalOrdersCount = Order::where('status', '!=', 'pending_payment')->count();
        $avgPrepTime = (int) round((float) (MenuItem::where('is_available', true)->avg('preparation_time') ?: 12));
        $todayRevenue = (float) Order::whereNotIn('status', ['cancelled', 'pending_payment'])
            ->where('created_at', '>=', $todayStartUtc)
            ->sum('total_amount');
        $totalRevenue = (float) Order::whereNotIn('status', ['cancelled', 'pending_payment'])->sum('total_amount');
        $displayRevenue = $todayRevenue > 0 ? $todayRevenue : $totalRevenue;

        $formatCompact = function (float $amount) use ($currency): string {
            if ($amount >= 1000) {
                $k = $amount / 1000;
                $formatted = fmod($k, 1) >= 0.05 ? number_format($k, 1) : number_format($k, 0);
                return $currency . $formatted . 'k';
            }
            return $currency . number_format($amount, 0);
        };

        $liveStats = [
            'venues_count' => Owner::where('role', '!=', 'SUPER_ADMIN')->count(),
            'hotels_count' => Owner::where('role', '!=', 'SUPER_ADMIN')->whereIn('business_type', ['HOTEL', 'BOTH'])->count(),
            'restaurants_count' => Owner::where('role', '!=', 'SUPER_ADMIN')->whereIn('business_type', ['RESTAURANT', 'BOTH'])->count(),
            'total_rooms' => Room::count(),
            'total_tables' => Table::count(),
            'showcase_total_rooms' => $totalShowcaseRooms,
            'showcase_occupied_rooms' => $occupiedShowcaseRooms,
            'occupancy_percent' => $occupancyPercent,
            'active_orders' => $activeOrdersCount,
            'total_orders' => $totalOrdersCount,
            'avg_prep_time' => $avgPrepTime,
            'display_revenue' => $formatCompact($displayRevenue),
            'revenue_label' => $todayRevenue > 0 ? "Today's Bill" : 'Total Revenue',
            'takeaway_venues' => Owner::where('role', '!=', 'SUPER_ADMIN')->where('takeaway_enabled', true)->count(),
            'service_requests' => HotelServiceRequest::count(),
        ];

        // Latest Live or Recent Order for KDS & Partner Bar (strictly from opt-in showcase venues)
        $featuredVenueIds = $featuredVenues->pluck('id')->all();
        $latestOrder = !empty($featuredVenueIds)
            ? Order::with(['owner:id,restaurant_name', 'hotel:id,restaurant_name'])
                ->whereNotIn('status', ['cancelled', 'pending_payment'])
                ->where(function ($q) use ($featuredVenueIds) {
                    $q->whereIn('owner_id', $featuredVenueIds)
                      ->orWhereIn('hotel_id', $featuredVenueIds);
                })
                ->orderByRaw("CASE WHEN status IN ('pending','preparing','ready') THEN 0 ELSE 1 END")
                ->orderBy('created_at', 'desc')
                ->first()
            : null;

        $latestOrderInfo = null;
        if ($latestOrder) {
            $shortCode = strtoupper(substr((string) $latestOrder->id, -4));
            $providerName = $latestOrder->owner?->restaurant_name ?? 'Kitchen';
            if ($latestOrder->order_type === 'room_service' && $latestOrder->room_number) {
                $headline = "#{$shortCode} • Room {$latestOrder->room_number} → {$providerName}" . ($latestOrder->hotel_id ? ' (Partner)' : '');
                $subline = $latestOrder->hotel_id
                    ? 'Auto-added to room bill & sent to partner kitchen'
                    : 'Charged to room folio & synced with kitchen';
            } elseif ($latestOrder->order_type === 'takeaway') {
                $token = $latestOrder->pickup_token ?: $shortCode;
                $headline = "{$token} • {$providerName} (Pickup)";
                $subline = 'Self-pickup ticket synced live with kitchen KDS';
            } else {
                $headline = "#{$shortCode} • Table {$latestOrder->table_number} • {$providerName}";
                $subline = 'Live table QR order synced directly to kitchen KDS';
            }
            $statusLabel = match ($latestOrder->status) {
                'pending' => 'Queued',
                'preparing' => 'Cooking',
                'ready' => 'Ready',
                'completed' => 'Served',
                default => ucfirst((string) $latestOrder->status),
            };
            $latestOrderInfo = [
                'headline' => $headline,
                'subline' => $subline,
                'status' => $statusLabel,
            ];
        }

        // Featured Partner Dish for Mobile Guest QR Preview
        $partnerRest = $showcaseHotel?->partnerRestaurant ?? $showcaseHotel?->partnerRestaurants?->first();
        $featuredDish = null;
        if ($partnerRest) {
            $featuredDish = MenuItem::with('owner:id,restaurant_name')
                ->where('owner_id', $partnerRest->id)
                ->where('is_available', true)
                ->orderBy('created_at', 'asc')
                ->first();
        }
        if (!$featuredDish) {
            $featuredDish = MenuItem::with('owner:id,restaurant_name')
                ->where('is_available', true)
                ->orderBy('created_at', 'asc')
                ->first();
        }
        $featuredRoomNumber = $pickedRooms->first()?->room_number ?? '101';

        // Real Subscription Plans from Database (ordered by effective monthly price)
        $plans = SubscriptionPlan::all()
            ->sortBy(fn ($p) => (float) $p->price > 0 ? (float) $p->price : ($p->getHalfYearlyTotal() / 6))
            ->values();
        $featuredPlan = $plans->firstWhere('business_type', 'COMBO')
            ?? $plans->firstWhere('tier', 'PRO')
            ?? $plans->skip(1)->first();

        return view('landing', [
            'settings' => $settings,
            'featuredVenues' => $featuredVenues,
            'showcaseHotel' => $showcaseHotel,
            'previewRooms' => $previewRooms,
            'liveStats' => $liveStats,
            'latestOrderInfo' => $latestOrderInfo,
            'featuredDish' => $featuredDish,
            'featuredRoomNumber' => $featuredRoomNumber,
            'plans' => $plans,
            'featuredPlanId' => $featuredPlan?->id,
        ]);
    }

    private function legalSettings(): array
    {
        return [
            'platform_name' => (string) PlatformSetting::get('platform_name', 'Vyora'),
            'support_email' => (string) PlatformSetting::get('support_email', 'support@vyora.com'),
            'support_phone' => (string) PlatformSetting::get('support_phone', ''),
        ];
    }

    public function terms()
    {
        return view('legal.terms', [
            'settings' => $this->legalSettings(),
        ]);
    }

    public function policy()
    {
        return view('legal.policy', [
            'settings' => $this->legalSettings(),
        ]);
    }

    public function login()
    {
        return view('auth.login');
    }

    public function register()
    {
        $freePlans = SubscriptionPlan::where('tier', 'FREE')
            ->whereIn('business_type', ['RESTAURANT', 'HOTEL', 'BOTH'])
            ->get()
            ->keyBy('business_type');

        $restFree = $freePlans->get('RESTAURANT');
        $hotelFree = $freePlans->get('HOTEL');
        $bothFree = $freePlans->get('BOTH');

        $restMaxTables = (int) ($restFree?->max_tables ?? 5);
        $hotelMaxRooms = (int) ($hotelFree?->max_rooms ?? 5);

        $planLimits = [
            'RESTAURANT' => [
                'maxTables' => $restMaxTables,
                'maxRooms' => (int) ($restFree?->max_rooms ?? 0),
            ],
            'HOTEL' => [
                'maxTables' => (int) ($hotelFree?->max_tables ?? 0),
                'maxRooms' => $hotelMaxRooms,
            ],
            'BOTH' => [
                'maxTables' => (int) ($bothFree?->max_tables ?? $restMaxTables),
                'maxRooms' => (int) ($bothFree?->max_rooms ?? $hotelMaxRooms),
            ],
        ];

        return view('auth.register', ['planLimits' => $planLimits]);
    }

    public function dashboard()
    {
        return view('dashboard.index');
    }

    public function orders()
    {
        return view('dashboard.orders');
    }

    public function kds()
    {
        return view('dashboard.kds');
    }

    public function billing()
    {
        return view('dashboard.billing');
    }

    public function menu()
    {
        return view('dashboard.menu');
    }

    public function tables()
    {
        return view('dashboard.tables');
    }

    public function reports()
    {
        return view('dashboard.reports');
    }

    public function staff()
    {
        return view('dashboard.staff');
    }

    public function settings(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        if (!$user) {
            $token = $request->cookie('token') ?? (session()->has('jwt_token') ? session('jwt_token') : null);
            if (!$token && $request->header('Authorization')) {
                $authHeader = $request->header('Authorization');
                if (str_starts_with($authHeader, 'Bearer ')) {
                    $token = substr($authHeader, 7);
                }
            }
            if ($token) {
                $verified = \App\Services\SecurityService::verifyJwtToken($token);
                if ($verified) {
                    $user = (object) $verified;
                }
            }
        }

        $owner = null;
        if ($user && isset($user->id)) {
            $owner = Owner::with('plan')->find($user->id);
        }
        return view('dashboard.settings', ['owner' => $owner]);
    }

    public function superadmin()
    {
        return view('superadmin.index', [
            'currencySymbol' => PlatformSetting::get('currency_symbol', '₹'),
        ]);
    }

    public function superadminRestaurants()
    {
        return view('superadmin.restaurants', [
            'plans' => SubscriptionPlan::orderBy('price', 'asc')->get(),
            'currencySymbol' => PlatformSetting::get('currency_symbol', '₹'),
        ]);
    }

    public function superadminActivity()
    {
        return view('superadmin.activity', [
            'currencySymbol' => PlatformSetting::get('currency_symbol', '₹'),
        ]);
    }

    public function superadminSettings()
    {
        return view('superadmin.settings', [
            'currencySymbol' => PlatformSetting::get('currency_symbol', '₹'),
        ]);
    }

    private function resolveAuthOwner(Request $request): ?Owner
    {
        $user = $request->attributes->get('auth_user');
        if (!$user) {
            $token = $request->cookie('token') ?? (session()->has('jwt_token') ? session('jwt_token') : null);
            if (!$token && $request->header('Authorization')) {
                $authHeader = $request->header('Authorization');
                if (str_starts_with($authHeader, 'Bearer ')) {
                    $token = substr($authHeader, 7);
                }
            }
            if ($token) {
                $verified = \App\Services\SecurityService::verifyJwtToken($token);
                if ($verified) {
                    $user = (object) $verified;
                }
            }
        }
        if ($user && isset($user->id)) {
            return Owner::find($user->id);
        }
        return null;
    }

    // Hotel PMS Views (Restricted to Hotel & Combo Properties)
    public function hotelRooms(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) {
            return redirect('/auth/login');
        }
        if ($owner->business_type === 'RESTAURANT') {
            return redirect('/dashboard');
        }
        return view('hotel.rooms');
    }

    public function hotelGuests(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) {
            return redirect('/auth/login');
        }
        if ($owner->business_type === 'RESTAURANT') {
            return redirect('/dashboard');
        }
        return view('hotel.guests');
    }

    public function hotelFolio(Request $request, string $bookingId)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) {
            return redirect('/auth/login');
        }
        if ($owner->business_type === 'RESTAURANT') {
            return redirect('/dashboard');
        }
        return view('hotel.folio', ['bookingId' => $bookingId]);
    }

    public function hotelServices(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) {
            return redirect('/auth/login');
        }
        if ($owner->business_type === 'RESTAURANT') {
            return redirect('/dashboard');
        }
        return view('hotel.services');
    }

    public function hotelPartner(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) {
            return redirect('/auth/login');
        }
        if ($owner->business_type === 'RESTAURANT') {
            return redirect('/dashboard');
        }
        return view('hotel.partner');
    }

    // Customer Dining View
    public function customerOrder(string $ownerId, string $tableNumber)
    {
        return view('order.index', [
            'ownerId' => $ownerId,
            'tableNumber' => $tableNumber,
        ]);
    }

    public function customerOrderSuccess(string $ownerId, string $tableNumber)
    {
        return view('order.success', [
            'ownerId' => $ownerId,
            'tableNumber' => $tableNumber,
        ]);
    }

    // Customer In-Room Guest Portal View
    public function customerRoom(string $hotelId, string $roomNumber)
    {
        return view('room.index', [
            'hotelId' => $hotelId,
            'roomNumber' => $roomNumber,
        ]);
    }

    // Customer Takeaway Directory (Browse Venues with Takeaway Enabled)
    public function takeawayDirectory()
    {
        $venues = Owner::where('takeaway_enabled', true)
            ->where('role', '!=', 'SUPER_ADMIN')
            ->withCount(['menuItems' => function ($q) {
                $q->where('is_available', true);
            }])
            ->with(['menuItems' => function ($q) {
                $q->where('is_available', true)->take(3);
            }])
            ->get();

        $cuisines = $venues->pluck('cuisine')->filter()->unique()->values();

        return view('takeaway.directory', [
            'venues' => $venues,
            'cuisines' => $cuisines,
        ]);
    }

    // Customer Takeaway / Self-Pickup View
    public function takeaway(string $username)
    {
        return view('takeaway.index', [
            'username' => $username,
            'initialMenu' => \App\Http\Controllers\Api\TakeawayController::buildMenuPayload($username),
        ]);
    }

    // Customer Takeaway Live Order Tracking View
    public function takeawayTrack(string $username, string $token)
    {
        return view('takeaway.track', [
            'username' => $username,
            'token' => $token,
        ]);
    }

    // Password Recovery Views (Email link — NO OTP)
    public function forgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function resetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    // Clean Slug-Based QR Route: /r/{slug}/{shortCode}
    public function slugTableOrder(string $slug, string $shortCode)
    {
        $owner = Owner::where('slug', $slug)->orWhere('username', $slug)->first();
        if (!$owner) {
            return response()->view('order.index', ['ownerId' => $slug, 'tableNumber' => 0], 404);
        }
        if ($owner->is_live === false) {
            return response('This venue is temporarily unavailable.', 503);
        }
        $qr = \App\Models\QrCode::where('owner_id', $owner->id)
            ->where('type', 'table')
            ->where('short_code', strtoupper($shortCode))
            ->first();
        if (!$qr || !$qr->is_active) {
            return response($qr ? 'This QR code has been deactivated.' : 'Invalid QR code.', 403);
        }
        $table = Table::where('owner_id', $owner->id)->where('id', $qr->linked_entity_id)->first();
        if (!$table) {
            return response('Table not found.', 404);
        }
        $sig = \App\Services\SecurityService::getTableSignature($owner->id, (int) $table->table_number, (int) $qr->version);
        return redirect("/order/{$owner->id}/{$table->table_number}?code={$sig}");
    }

    // Clean Slug-Based Room QR Route: /h/{slug}/{shortCode}
    public function slugRoomOrder(string $slug, string $shortCode)
    {
        $owner = Owner::where('slug', $slug)->orWhere('username', $slug)->first();
        if (!$owner) {
            return response('Property not found.', 404);
        }
        if ($owner->is_live === false) {
            return response('This property is temporarily unavailable.', 503);
        }
        $qr = \App\Models\QrCode::where('owner_id', $owner->id)
            ->where('type', 'room')
            ->where('short_code', strtoupper($shortCode))
            ->first();
        if (!$qr || !$qr->is_active) {
            return response($qr ? 'This QR code has been deactivated.' : 'Invalid QR code.', 403);
        }
        $room = Room::where('owner_id', $owner->id)->where('id', $qr->linked_entity_id)->first();
        if (!$room) {
            return response('Room not found.', 404);
        }
        $sig = \App\Services\SecurityService::getRoomSignature($owner->id, (string) $room->room_number, (int) $qr->version);
        return redirect("/room/{$owner->id}/{$room->room_number}?code={$sig}");
    }

    // Hotel Common-Area QR Route: /h/{slug}/area/{areaCode}
    public function areaOrder(Request $request, string $slug, string $areaCode)
    {
        $hotel = Owner::where('slug', $slug)->orWhere('username', $slug)->first();
        if (!$hotel || !in_array($hotel->business_type, ['HOTEL', 'BOTH'], true)) {
            return response('Property not found.', 404);
        }
        $area = \App\Models\PropertyArea::where('owner_id', $hotel->id)
            ->where('area_code', strtoupper($areaCode))
            ->where('is_active', true)
            ->first();
        if (!$area) {
            return response('Service area QR not found or inactive.', 404);
        }

        $qr = \App\Models\QrCode::where('type', 'area')->where('linked_entity_id', $area->id)->first();
        if ($qr && !$qr->is_active) {
            return response('This QR code has been deactivated.', 403);
        }
        \App\Services\QRService::recordScan($qr);

        $roomNumber = trim((string) $request->query('roomNumber', ''));
        $error = null;
        if ($roomNumber !== '') {
            $room = Room::where('owner_id', $hotel->id)
                ->where('room_number', $roomNumber)
                ->where('status', 'occupied')
                ->first();
            if ($room) {
                $ver = \App\Services\QRService::getEffectiveVersion('room', $room->id);
                $sig = \App\Services\SecurityService::getRoomSignature($hotel->id, (string) $room->room_number, $ver);
                return redirect("/room/{$hotel->id}/{$room->room_number}?code={$sig}&area=" . urlencode($area->name));
            }
            $error = "Room {$roomNumber} does not have an active check-in. Please verify your room number or visit the front desk.";
        }

        return view('room.area', [
            'hotel' => $hotel,
            'area' => $area,
            'error' => $error,
        ]);
    }

    // Dashboard Onboarding, Notifications & Audit Log Views
    public function setupWizard(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) {
            return redirect('/auth/login');
        }
        return view('dashboard.setup-wizard', ['owner' => $owner]);
    }

    public function notifications(Request $request)
    {
        return view('dashboard.notifications');
    }

    public function auditLogs(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) {
            return redirect('/auth/login');
        }
        return view('dashboard.audit-logs');
    }

    public function bills(Request $request)
    {
        return view('dashboard.bills');
    }

    public function coupons(Request $request)
    {
        return view('dashboard.coupons');
    }

    public function cashReconciliation(Request $request)
    {
        return view('dashboard.cash-reconciliation');
    }

    public function combos(Request $request)
    {
        return view('dashboard.combos');
    }

    public function hotelRequests(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) {
            return redirect('/auth/login');
        }
        // Hotels use /dashboard/hotel/partner
        if (in_array($owner->business_type, ['HOTEL', 'BOTH'], true)) {
            return redirect('/dashboard/hotel/partner');
        }
        // Strict isolation: independent restaurants with zero requests/links go back to dashboard
        $hasAny = \App\Models\HotelPartnership::where('restaurant_id', $owner->id)
            ->whereIn('status', ['pending', 'active'])
            ->exists()
            || $owner->activeConnectedHotelsCount() > 0;
        if (!$hasAny) {
            return redirect('/dashboard');
        }
        return view('dashboard.hotel-requests');
    }

    public function qrPrint(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) return redirect('/auth/login');
        $tables = in_array($owner->business_type, ['RESTAURANT', 'BOTH'], true) ? Table::where('owner_id', $owner->id)->where('is_active', true)->orderBy('table_number')->get() : collect();
        $rooms = in_array($owner->business_type, ['HOTEL', 'BOTH'], true) ? Room::where('owner_id', $owner->id)->orderBy('room_number')->get() : collect();
        return view('dashboard.qr-print', compact('owner', 'tables', 'rooms'));
    }

    public function reservations() { return view('dashboard.reservations'); }
    public function floorPlan() { return view('dashboard.floor-plan'); }
    public function waiter() { return view('dashboard.waiter'); }
    public function hotelHousekeeping(Request $request)
    {
        $owner = $this->resolveAuthOwner($request);
        if (!$owner) return redirect('/auth/login');
        if ($owner->business_type === 'RESTAURANT') return redirect('/dashboard');
        return view('hotel.housekeeping');
    }

    public function inventory() { return view('dashboard.inventory'); }
    public function staffHr() { return view('dashboard.staff-hr'); }
    public function feedback() { return view('dashboard.feedback'); }
}
