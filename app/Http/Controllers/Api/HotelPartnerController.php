<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HotelPartnership;
use App\Models\Order;
use App\Models\Owner;
use App\Models\PartnerDispute;
use App\Models\PartnerSettlement;
use App\Services\AuditService;
use App\Services\BroadcastService;
use App\Services\GeoLocationService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HotelPartnerController extends Controller
{
    /**
     * GET /api/hotel/partner (HOTEL / BOTH ONLY — Restaurants get 403!)
     * Discovers nearby restaurants sorted by Haversine distance parsed from google_maps_link.
     */
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);

        if (!$owner || !in_array($owner->business_type, ['HOTEL', 'BOTH'], true)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'HOTEL_ONLY', 'message' => 'Only hotel properties can discover nearby restaurants and send partnership requests.'],
            ], 403);
        }

        $this->ensureCoords($owner);

        $maxDistanceKm = $request->query('maxDistanceKm') !== null && $request->query('maxDistanceKm') !== ''
            ? (float) $request->query('maxDistanceKm')
            : null;
        $cuisineFilter = strtolower(trim((string) $request->query('cuisine', '')));
        $search = strtolower(trim((string) $request->query('search', '')));

        $partnerships = HotelPartnership::where('hotel_id', $owner->id)
            ->with('restaurant:id,restaurant_name,owner_name,cuisine,phone,email,city,address,google_maps_link,latitude,longitude')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->keyBy('restaurant_id');

        $candidates = Owner::where('id', '!=', $owner->id)
            ->whereIn('business_type', ['RESTAURANT', 'BOTH'])
            ->where('role', '!=', 'SUPER_ADMIN')
            ->where('subscription_status', '!=', 'suspended')
            ->withCount('menuItems')
            ->get();

        $available = [];
        foreach ($candidates as $r) {
            $this->ensureCoords($r);

            if ($cuisineFilter !== '' && !str_contains(strtolower((string) $r->cuisine), $cuisineFilter)) {
                continue;
            }
            if ($search !== '' && !str_contains(strtolower($r->restaurant_name . ' ' . $r->city . ' ' . $r->address), $search)) {
                continue;
            }

            $distanceKm = null;
            if ($owner->latitude !== null && $owner->longitude !== null && $r->latitude !== null && $r->longitude !== null) {
                $distanceKm = GeoLocationService::haversineDistanceKm(
                    (float) $owner->latitude,
                    (float) $owner->longitude,
                    (float) $r->latitude,
                    (float) $r->longitude
                );
            }

            if ($maxDistanceKm !== null && ($distanceKm === null || $distanceKm > $maxDistanceKm)) {
                continue;
            }

            $p = $partnerships->get($r->id);
            $available[] = [
                'id' => $r->id,
                'name' => $r->restaurant_name,
                'ownerName' => $r->owner_name,
                'cuisine' => $r->cuisine,
                'phone' => $r->phone,
                'city' => $r->city,
                'address' => $r->address,
                'googleMapsLink' => $r->google_maps_link,
                'itemCount' => (int) $r->menu_items_count,
                'distanceKm' => $distanceKm,
                'locationAvailable' => $distanceKm !== null,
                'partnershipId' => $p?->id,
                'partnershipStatus' => $p?->status,
                'isLinked' => $p && $p->status === 'active',
                'rejectedReason' => $p?->status === 'rejected' ? $p->rejected_reason : null,
                'rejectedAt' => $p?->status === 'rejected' ? $p->rejected_at?->toISOString() : null,
            ];
        }

        // Sort nearest-first; venues without pinned coordinates appear after pinned ones
        usort($available, function ($a, $b) {
            if ($a['distanceKm'] === null && $b['distanceKm'] === null) {
                return strcmp((string) $a['name'], (string) $b['name']);
            }
            if ($a['distanceKm'] === null) return 1;
            if ($b['distanceKm'] === null) return -1;
            return $a['distanceKm'] <=> $b['distanceKm'];
        });

        $linked = $partnerships->values()->where('status', 'active')->values()->map(fn (HotelPartnership $p) => $this->formatPartnership($p, 'hotel'));
        $outgoing = $partnerships->values()->whereIn('status', ['pending', 'rejected', 'paused', 'terminated'])->values()->map(fn (HotelPartnership $p) => $this->formatPartnership($p, 'hotel'));

        return response()->json([
            'success' => true,
            'data' => [
                'hotelLocationSet' => $owner->latitude !== null && $owner->longitude !== null,
                'linkedPartners' => $linked,
                'outgoingRequests' => $outgoing,
                'partnerHotels' => [],
                'availableRestaurants' => $available,
            ],
        ]);
    }

    /**
     * POST /api/hotel/partner/request (HOTEL / BOTH ONLY — Restaurants get 403!)
     */
    public function sendRequest(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $hotel = Owner::find($user->id);

        if (!$hotel || !in_array($hotel->business_type, ['HOTEL', 'BOTH'], true)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'HOTEL_ONLY', 'message' => 'Only hotel properties can send partnership requests.'],
            ], 403);
        }

        $validated = $request->validate([
            'restaurantId' => 'required|uuid',
            'billing_mode' => 'nullable|in:folio,direct',
            'commission_percentage' => 'nullable|numeric|min:0|max:80',
            'delivery_arrangement' => 'nullable|in:restaurant_delivers_lobby,restaurant_delivers_room,hotel_picks_up',
            'delivery_charge_amount' => 'nullable|numeric|min:0',
            'delivery_charge_bearer' => 'nullable|in:guest,hotel,restaurant,split',
            'min_order_value' => 'nullable|numeric|min:0',
            'max_delivery_time_minutes' => 'nullable|integer|min:10|max:180',
            'share_type' => 'nullable|in:full_menu,selected_items',
            'settlement_frequency' => 'nullable|in:daily,weekly,monthly',
            'request_message' => 'nullable|string|max:600',
        ]);

        $restaurantId = $validated['restaurantId'];
        if ($restaurantId === $hotel->id) {
            return response()->json(['success' => false, 'error' => ['code' => 'SELF_LINK_FORBIDDEN', 'message' => 'Cannot partner with yourself.']], 422);
        }

        $restaurant = Owner::where('id', $restaurantId)
            ->whereIn('business_type', ['RESTAURANT', 'BOTH'])
            ->where('role', '!=', 'SUPER_ADMIN')
            ->first();
        if (!$restaurant) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Eligible restaurant not found.']], 404);
        }

        $partnership = HotelPartnership::withTrashed()
            ->where('hotel_id', $hotel->id)
            ->where('restaurant_id', $restaurant->id)
            ->first();

        if ($partnership && $partnership->status === 'active' && !$partnership->trashed()) {
            return response()->json(['success' => false, 'error' => ['code' => 'ALREADY_ACTIVE', 'message' => 'Already partnered with this restaurant.']], 409);
        }

        $payload = [
            'status' => 'pending',
            'billing_mode' => $validated['billing_mode'] ?? 'folio',
            'commission_percentage' => $validated['commission_percentage'] ?? 0,
            'delivery_arrangement' => $validated['delivery_arrangement'] ?? 'restaurant_delivers_lobby',
            'delivery_charge_amount' => $validated['delivery_charge_amount'] ?? 0,
            'delivery_charge_bearer' => $validated['delivery_charge_bearer'] ?? 'guest',
            'min_order_value' => $validated['min_order_value'] ?? 0,
            'max_delivery_time_minutes' => $validated['max_delivery_time_minutes'] ?? 45,
            'share_type' => $validated['share_type'] ?? 'full_menu',
            'settlement_frequency' => $validated['settlement_frequency'] ?? 'weekly',
            'initiated_by' => 'hotel',
            'request_message' => $validated['request_message'] ?? null,
            'rejected_reason' => null,
            'rejected_at' => null,
            'counter_terms' => null,
            'deleted_at' => null,
        ];

        if ($partnership) {
            $partnership->fill($payload);
            $partnership->save();
        } else {
            $partnership = HotelPartnership::create(array_merge($payload, [
                'hotel_id' => $hotel->id,
                'restaurant_id' => $restaurant->id,
            ]));
        }

        NotificationService::create(
            $restaurant->id,
            'partnership_request',
            "New Hotel Request • {$hotel->restaurant_name}",
            "{$hotel->restaurant_name} sent a dining partnership request. Review and accept or reject.",
            'owner',
            null,
            ['partnershipId' => $partnership->id, 'hotelId' => $hotel->id],
            'high'
        );
        BroadcastService::emitToRestaurant($restaurant->id, 'partner:request', [
            'id' => $partnership->id,
            'hotelName' => $hotel->restaurant_name,
        ]);
        AuditService::log('partnership.request_sent', $hotel->id, 'hotel_partnership', $partnership->id, null, ['restaurantId' => $restaurant->id, 'billing_mode' => $partnership->billing_mode], $partnership->request_message, $request);

        return response()->json([
            'success' => true,
            'data' => $this->formatPartnership($partnership->load('restaurant'), 'hotel'),
            'message' => "Partnership request sent to {$restaurant->restaurant_name}. Waiting for their approval.",
        ], 201);
    }

    /**
     * Backward-compatible POST /api/hotel/partner
     * Never force-links without restaurant consent! link=true sends a pending request; link=false terminates/withdraws.
     */
    public function togglePartner(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'restaurantId' => 'required|uuid',
            'link' => 'required|boolean',
        ]);

        if ($validated['link']) {
            return $this->sendRequest($request);
        }

        $hotelId = $user->id;
        $restaurantId = $validated['restaurantId'];
        DB::table('hotel_partner_restaurants')->where('hotel_id', $hotelId)->where('restaurant_id', $restaurantId)->delete();
        $p = HotelPartnership::where('hotel_id', $hotelId)->where('restaurant_id', $restaurantId)->first();
        if ($p) {
            $p->status = 'terminated';
            $p->terminated_at = now();
            $p->terminated_by = 'hotel';
            $p->terminated_reason = $request->input('reason') ?: 'Unlinked by hotel';
            $p->save();
        }
        $hotel = Owner::find($hotelId);
        if ($hotel && $hotel->partner_restaurant_id === $restaurantId) {
            $next = HotelPartnership::where('hotel_id', $hotelId)->where('status', 'active')->value('restaurant_id');
            $hotel->partner_restaurant_id = $next ?: null;
            $hotel->save();
        }

        return response()->json(['success' => true, 'message' => 'Partnership unlinked.']);
    }

    public function withdrawRequest(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $p = HotelPartnership::where('hotel_id', $user->id)->where('id', $id)->where('status', 'pending')->first();
        if (!$p) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Pending request not found']], 404);
        }
        $p->status = 'terminated';
        $p->terminated_at = now();
        $p->terminated_by = 'hotel';
        $p->terminated_reason = 'Withdrawn by hotel';
        $p->save();

        return response()->json(['success' => true, 'message' => 'Partnership request withdrawn.']);
    }

    /**
     * GET /api/restaurant/hotel-requests
     * Returns incoming requests & active hotel connections for a restaurant.
     */
    public function incomingRequests(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']], 404);
        }

        $items = HotelPartnership::where('restaurant_id', $owner->id)
            ->with('hotel:id,restaurant_name,owner_name,phone,email,city,address,google_maps_link')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'active' THEN 1 ELSE 2 END")
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'pendingHotelRequestsCount' => $items->where('status', 'pending')->count(),
                'activeConnectedHotelsCount' => $items->where('status', 'active')->count(),
                'requests' => $items->map(fn (HotelPartnership $p) => $this->formatPartnership($p, 'restaurant'))->values(),
            ],
        ]);
    }

    /**
     * POST /api/restaurant/hotel-requests/{id}/respond
     * action: accept | reject (REQUIRES reason!) | counter
     */
    public function respondToRequest(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'action' => 'required|in:accept,reject,counter',
            'reason' => 'nullable|string|max:600',
            'counter_terms' => 'nullable|array',
        ]);

        $p = HotelPartnership::where('restaurant_id', $user->id)
            ->where('id', $id)
            ->where('status', 'pending')
            ->with(['hotel', 'restaurant'])
            ->first();

        if (!$p) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Pending hotel request not found.']], 404);
        }

        $action = $validated['action'];
        $restName = $p->restaurant?->restaurant_name ?? 'Restaurant';

        if ($action === 'reject') {
            $reason = trim((string) ($validated['reason'] ?? ''));
            if (strlen($reason) < 3) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'REASON_REQUIRED', 'message' => 'Please provide a reason for rejecting this hotel request (visible to the hotel).'],
                ], 422);
            }

            $p->status = 'rejected';
            $p->rejected_reason = $reason;
            $p->rejected_at = now();
            $p->save();

            DB::table('hotel_partner_restaurants')
                ->where('hotel_id', $p->hotel_id)
                ->where('restaurant_id', $p->restaurant_id)
                ->delete();

            NotificationService::create(
                $p->hotel_id,
                'partnership_rejected',
                "Request Rejected • {$restName}",
                "{$restName} declined your partnership request. Reason: {$reason}",
                'owner',
                null,
                ['partnershipId' => $p->id, 'rejectedReason' => $reason],
                'high'
            );
            AuditService::log('partnership.rejected', $user->id, 'hotel_partnership', $p->id, ['status' => 'pending'], ['status' => 'rejected', 'reason' => $reason], $reason, $request);

            return response()->json(['success' => true, 'data' => $this->formatPartnership($p, 'restaurant'), 'message' => 'Request rejected. The hotel has been notified with your reason.']);
        }

        if ($action === 'counter') {
            $p->counter_terms = $validated['counter_terms'] ?? [];
            $p->request_message = trim((string) ($validated['reason'] ?? $p->request_message)) ?: $p->request_message;
            $p->save();

            NotificationService::create(
                $p->hotel_id,
                'partnership_counter',
                "Counter Proposal • {$restName}",
                "{$restName} sent updated terms for your partnership request.",
                'owner',
                null,
                ['partnershipId' => $p->id, 'counterTerms' => $p->counter_terms],
                'normal'
            );

            return response()->json(['success' => true, 'data' => $this->formatPartnership($p, 'restaurant'), 'message' => 'Counter proposal sent to the hotel.']);
        }

        // Accept → activate partnership & sync legacy pivot for seamless compatibility
        $p->status = 'active';
        $p->accepted_at = now();
        $p->rejected_reason = null;
        $p->save();

        $pivotExists = DB::table('hotel_partner_restaurants')
            ->where('hotel_id', $p->hotel_id)
            ->where('restaurant_id', $p->restaurant_id)
            ->exists();
        if (!$pivotExists) {
            DB::table('hotel_partner_restaurants')->insert([
                'id' => (string) Str::uuid(),
                'hotel_id' => $p->hotel_id,
                'restaurant_id' => $p->restaurant_id,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('hotel_partner_restaurants')
                ->where('hotel_id', $p->hotel_id)
                ->where('restaurant_id', $p->restaurant_id)
                ->update(['is_active' => true, 'updated_at' => now()]);
        }

        $hotel = Owner::find($p->hotel_id);
        if ($hotel && !$hotel->partner_restaurant_id) {
            $hotel->partner_restaurant_id = $p->restaurant_id;
            $hotel->save();
        }

        NotificationService::create(
            $p->hotel_id,
            'partnership_accepted',
            "Partner Accepted • {$restName}",
            "{$restName} accepted your partnership request! Guests can now order from their menu.",
            'owner',
            null,
            ['partnershipId' => $p->id],
            'high'
        );
        AuditService::log('partnership.accepted', $user->id, 'hotel_partnership', $p->id, ['status' => 'pending'], ['status' => 'active'], null, $request);

        return response()->json(['success' => true, 'data' => $this->formatPartnership($p, 'restaurant'), 'message' => "Accepted partnership with {$hotel?->restaurant_name}!"]);
    }

    public function updateStatus(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'status' => 'required|in:active,paused,terminated',
            'reason' => 'nullable|string|max:500',
        ]);

        $p = HotelPartnership::where('id', $id)
            ->where(fn ($q) => $q->where('hotel_id', $user->id)->orWhere('restaurant_id', $user->id))
            ->first();
        if (!$p) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Partnership not found']], 404);
        }

        $actorSide = $p->hotel_id === $user->id ? 'hotel' : 'restaurant';
        $p->status = $validated['status'];
        if ($validated['status'] === 'paused') {
            $p->paused_at = now();
            $p->paused_reason = $validated['reason'] ?? null;
        } elseif ($validated['status'] === 'terminated') {
            $p->terminated_at = now();
            $p->terminated_reason = $validated['reason'] ?? null;
            $p->terminated_by = $actorSide;
            DB::table('hotel_partner_restaurants')->where('hotel_id', $p->hotel_id)->where('restaurant_id', $p->restaurant_id)->delete();
        } elseif ($validated['status'] === 'active') {
            $p->paused_at = null;
            $p->paused_reason = null;
        }
        $p->save();

        return response()->json(['success' => true, 'data' => $p, 'message' => 'Partnership status updated.']);
    }

    public function listSettlements(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $p = HotelPartnership::where('id', $id)
            ->where(fn ($q) => $q->where('hotel_id', $user->id)->orWhere('restaurant_id', $user->id))
            ->first();
        if (!$p) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Partnership not found']], 404);
        }

        $settlements = PartnerSettlement::where('partnership_id', $p->id)->orderBy('period_end', 'desc')->get();
        $disputes = PartnerDispute::where('partnership_id', $p->id)->orderBy('created_at', 'desc')->get();

        return response()->json(['success' => true, 'data' => ['settlements' => $settlements, 'disputes' => $disputes]]);
    }

    public function generateSettlement(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
        ]);

        $p = HotelPartnership::where('id', $id)
            ->where(fn ($q) => $q->where('hotel_id', $user->id)->orWhere('restaurant_id', $user->id))
            ->first();
        if (!$p) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Partnership not found']], 404);
        }

        $start = Carbon::parse($validated['period_start'])->startOfDay();
        $end = Carbon::parse($validated['period_end'])->endOfDay();

        $orders = Order::where('hotel_id', $p->hotel_id)
            ->where('owner_id', $p->restaurant_id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $gross = round((float) $orders->sum('total_amount'), 2);
        $commPct = (float) $p->commission_percentage;
        $commAmt = round($gross * ($commPct / 100), 2);
        $deliv = round((float) $orders->sum('delivery_charge'), 2);
        $disputed = round((float) PartnerDispute::where('partnership_id', $p->id)->where('status', 'open')->sum('disputed_amount'), 2);
        $net = round(max(0, $gross - $commAmt - $disputed), 2);

        $settlement = PartnerSettlement::create([
            'partnership_id' => $p->id,
            'hotel_id' => $p->hotel_id,
            'restaurant_id' => $p->restaurant_id,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'total_orders' => $orders->count(),
            'gross_amount' => $gross,
            'commission_percentage' => $commPct,
            'commission_amount' => $commAmt,
            'delivery_charges' => $deliv,
            'disputed_amount' => $disputed,
            'net_payable' => $net,
            'status' => 'pending',
        ]);

        return response()->json(['success' => true, 'data' => $settlement, 'message' => 'Settlement statement generated.'], 201);
    }

    public function markSettled(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $s = PartnerSettlement::where('id', $id)
            ->where(fn ($q) => $q->where('hotel_id', $user->id)->orWhere('restaurant_id', $user->id))
            ->first();
        if (!$s) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Settlement not found']], 404);
        }

        $s->status = 'settled';
        $s->payment_reference = $request->input('payment_reference');
        $s->settled_at = now();
        $s->settled_by = $user->staffId ?? $user->id;
        $s->notes = $request->input('notes');
        $s->save();

        return response()->json(['success' => true, 'data' => $s, 'message' => 'Settlement marked as completed.']);
    }

    public function raiseDispute(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $validated = $request->validate([
            'order_id' => 'nullable|uuid',
            'reason' => 'required|string|max:600',
            'evidence_notes' => 'nullable|string|max:1000',
            'disputed_amount' => 'required|numeric|min:0',
        ]);

        $p = HotelPartnership::where('id', $id)
            ->where(fn ($q) => $q->where('hotel_id', $user->id)->orWhere('restaurant_id', $user->id))
            ->first();
        if (!$p) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Partnership not found']], 404);
        }

        $dispute = PartnerDispute::create([
            'partnership_id' => $p->id,
            'order_id' => $validated['order_id'] ?? null,
            'raised_by_owner_id' => $user->id,
            'reason' => $validated['reason'],
            'evidence_notes' => $validated['evidence_notes'] ?? null,
            'disputed_amount' => $validated['disputed_amount'],
            'status' => 'open',
        ]);

        return response()->json(['success' => true, 'data' => $dispute, 'message' => 'Dispute raised and amount held from next settlement.'], 201);
    }

    private function ensureCoords(Owner $owner): void
    {
        if (($owner->latitude === null || $owner->longitude === null) && !empty($owner->google_maps_link)) {
            $coords = GeoLocationService::extractCoordsFromGoogleMapsUrl($owner->google_maps_link, false);
            if ($coords) {
                $owner->timestamps = false;
                $owner->latitude = $coords['latitude'];
                $owner->longitude = $coords['longitude'];
                $owner->save();
                $owner->timestamps = true;
            }
        }
    }

    private function formatPartnership(HotelPartnership $p, string $viewerSide): array
    {
        $counterparty = $viewerSide === 'hotel' ? $p->restaurant : $p->hotel;
        return [
            'id' => $p->id,
            'hotelId' => $p->hotel_id,
            'restaurantId' => $p->restaurant_id,
            'name' => $counterparty?->restaurant_name ?? 'Venue',
            'ownerName' => $counterparty?->owner_name,
            'cuisine' => $counterparty?->cuisine,
            'phone' => $counterparty?->phone,
            'city' => $counterparty?->city,
            'address' => $counterparty?->address,
            'status' => $p->status,
            'billingMode' => $p->billing_mode,
            'commissionPercentage' => (float) $p->commission_percentage,
            'deliveryArrangement' => $p->delivery_arrangement,
            'deliveryChargeAmount' => (float) $p->delivery_charge_amount,
            'deliveryChargeBearer' => $p->delivery_charge_bearer,
            'minOrderValue' => (float) $p->min_order_value,
            'maxDeliveryTimeMinutes' => (int) $p->max_delivery_time_minutes,
            'shareType' => $p->share_type,
            'settlementFrequency' => $p->settlement_frequency,
            'requestMessage' => $p->request_message,
            'rejectedReason' => $p->rejected_reason,
            'rejectedAt' => $p->rejected_at?->toISOString(),
            'counterTerms' => $p->counter_terms,
            'acceptedAt' => $p->accepted_at?->toISOString(),
            'updatedAt' => $p->updated_at?->toISOString(),
        ];
    }
}
