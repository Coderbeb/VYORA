<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Owner;
use App\Models\Table;
use App\Models\Room;
use App\Models\StaffMember;
use App\Models\SubscriptionPlan;
use App\Services\SecurityService;
use App\Services\QRService;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'venue' => 'nullable|string',
        ]);

        $rawUsername = trim($request->input('username'));
        $password = (string) $request->input('password');
        $venueInput = trim($request->input('venue', ''));

        // Brute-force lockout check (10-minute cooldown after 10 failed attempts)
        $lockKey = 'login_fail_' . sha1(strtolower($venueInput . '|' . $rawUsername) . '|' . $request->ip());
        $attempts = (int) \Illuminate\Support\Facades\Cache::get($lockKey, 0);
        if ($attempts >= 10) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'TOO_MANY_ATTEMPTS', 'message' => 'Too many failed login attempts. Please wait 10 minutes or reset your password via email.']
            ], 429);
        }

        // Check for compound username format e.g. 'spicehub/rahul' or 'rahul@spicehub'
        $venueSlug = $venueInput;
        $username = $rawUsername;

        if (empty($venueSlug)) {
            if (str_contains($rawUsername, '/')) {
                [$venueSlug, $username] = explode('/', $rawUsername, 2);
            } elseif (str_contains($rawUsername, '@') && !filter_var($rawUsername, FILTER_VALIDATE_EMAIL)) {
                [$username, $venueSlug] = explode('@', $rawUsername, 2);
            }
        }

        $venueSlug = trim($venueSlug);
        $username = trim($username);

        // 1. If Venue is explicitly specified (via Staff tab, venue param, or compound username)
        if (!empty($venueSlug)) {
            $venue = Owner::whereRaw('LOWER(username) = ?', [strtolower($venueSlug)])
                ->orWhere('id', $venueSlug)
                ->first();

            if ($venue) {
                if ($venue->subscription_status === 'suspended') {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'ACCOUNT_SUSPENDED', 'message' => 'This venue account is suspended. Please contact support.']
                    ], 403);
                }

                $candidates = StaffMember::where('owner_id', $venue->id)
                    ->where('is_active', true)
                    ->where(function ($q) use ($username) {
                        $q->where('username', strtolower($username))
                          ->orWhere('username', $username)
                          ->orWhere('pin', $username);
                    })
                    ->get();

                $exactUsername = $candidates->filter(
                    fn ($s) => strtolower((string) $s->username) === strtolower($username)
                )->values();
                $pool = $exactUsername->isNotEmpty() ? $exactUsername : $candidates;

                $matched = $pool->filter(function ($st) use ($password) {
                    return SecurityService::comparePassword($password, $st->password_hash)
                        || (!empty($st->pin) && $password === (string) $st->pin);
                })->values();

                if ($matched->count() === 1) {
                    \Illuminate\Support\Facades\Cache::forget($lockKey);
                    return $this->generateStaffAuthResponse($venue, $matched->first());
                }

                if ($matched->count() > 1) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'AMBIGUOUS_CREDENTIALS', 'message' => 'Multiple staff share this PIN. Please log in with your staff username.']
                    ], 422);
                }
            }

            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_CREDENTIALS', 'message' => 'Invalid venue, staff username or PIN/password']
            ], 401);
        }

        // 2. No venue specified: Check Venue Owner / Super Admin
        $owner = Owner::whereRaw('LOWER(username) = ?', [strtolower($username)])->first();
        if ($owner && SecurityService::comparePassword($password, $owner->password_hash)) {
            \Illuminate\Support\Facades\Cache::forget($lockKey);
            return $this->generateOwnerAuthResponse($owner);
        }

        // 3. No venue specified: Search Staff across venues
        $staffQuery = StaffMember::where(function ($q) use ($username) {
            $q->where('username', strtolower($username))
              ->orWhere('username', $username);
        })->where('is_active', true)->get();

        if ($staffQuery->count() === 1) {
            $staff = $staffQuery->first();
            $passwordMatches = SecurityService::comparePassword($password, $staff->password_hash)
                || (!empty($staff->pin) && $password === (string) $staff->pin);

            if ($passwordMatches) {
                $venue = Owner::find($staff->owner_id);
                if ($venue) {
                    return $this->generateStaffAuthResponse($venue, $staff);
                }
            }
        } elseif ($staffQuery->count() > 1) {
            // Multiple venues have a staff member with this username - check matching passwords
            $matched = [];
            foreach ($staffQuery as $st) {
                if (SecurityService::comparePassword($password, $st->password_hash) || (!empty($st->pin) && $password === (string) $st->pin)) {
                    $matched[] = $st;
                }
            }

            if (count($matched) === 1) {
                $staff = $matched[0];
                $venue = Owner::find($staff->owner_id);
                if ($venue) {
                    return $this->generateStaffAuthResponse($venue, $staff);
                }
            } else {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'AMBIGUOUS_VENUE',
                        'message' => 'Multiple venues found for this username. Please switch to the Staff Station tab and enter your Venue ID.'
                    ]
                ], 422);
            }
        }

        \Illuminate\Support\Facades\Cache::put($lockKey, $attempts + 1, now()->addMinutes(10));

        return response()->json([
            'success' => false,
            'error' => ['code' => 'INVALID_CREDENTIALS', 'message' => 'Invalid username or password']
        ], 401);
    }

    private function generateOwnerAuthResponse(Owner $owner)
    {
        if ($owner->subscription_status === 'suspended' && strtoupper((string) $owner->role) !== 'SUPER_ADMIN') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ACCOUNT_SUSPENDED', 'message' => 'This venue account is suspended. Please contact support.']
            ], 403);
        }
        $owner->syncSubscriptionExpiry();
        $hasConnectedHotel = $owner->hasConnectedHotel();
        $pendingHotelRequestsCount = $owner->pendingHotelRequestsCount();
        $activeConnectedHotelsCount = $owner->activeConnectedHotelsCount();
        $token = SecurityService::generateJwtToken([
            'id' => $owner->id,
            'username' => $owner->username,
            'email' => $owner->email,
            'role' => $owner->role,
            'businessType' => $owner->business_type,
            'hasConnectedHotel' => $hasConnectedHotel,
            'isStaff' => false,
            'tv' => (int) ($owner->token_version ?? 1),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'owner' => [
                    'id' => $owner->id,
                    'username' => $owner->username,
                    'slug' => $owner->slug,
                    'email' => $owner->email,
                    'restaurantName' => $owner->restaurant_name,
                    'ownerName' => $owner->owner_name,
                    'role' => $owner->role,
                    'businessType' => $owner->business_type,
                    'hasConnectedHotel' => $hasConnectedHotel,
                    'pendingHotelRequestsCount' => $pendingHotelRequestsCount,
                    'activeConnectedHotelsCount' => $activeConnectedHotelsCount,
                    'hasHotelPartnerActivity' => $activeConnectedHotelsCount > 0 || $pendingHotelRequestsCount > 0,
                    'isLive' => (bool) ($owner->is_live ?? true),
                    'setupCompleted' => (bool) ($owner->setup_completed ?? true),
                    'isStaff' => false,
                ]
            ]
        ]);
    }

    private function generateStaffAuthResponse(Owner $venue, StaffMember $staff)
    {
        if ($venue->subscription_status === 'suspended') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ACCOUNT_SUSPENDED', 'message' => 'This venue account is suspended. Please contact support.']
            ], 403);
        }
        $venue->syncSubscriptionExpiry();
        $staff->timestamps = false;
        $staff->last_login = now();
        $staff->save();
        $staff->timestamps = true;

        $hasConnectedHotel = $venue->hasConnectedHotel();
        $pendingHotelRequestsCount = $venue->pendingHotelRequestsCount();
        $activeConnectedHotelsCount = $venue->activeConnectedHotelsCount();
        $token = SecurityService::generateJwtToken([
            'id' => $venue->id,
            'venueId' => $venue->id,
            'staffId' => $staff->id,
            'staffName' => $staff->name,
            'username' => $staff->username,
            'email' => $staff->email ?? $venue->email,
            'role' => $staff->role,
            'businessType' => $venue->business_type,
            'hasConnectedHotel' => $hasConnectedHotel,
            'isStaff' => true,
            'tv' => (int) ($staff->token_version ?? 1),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'owner' => [
                    'id' => $venue->id,
                    'venueId' => $venue->id,
                    'staffId' => $staff->id,
                    'username' => $staff->username,
                    'slug' => $venue->slug,
                    'email' => $staff->email ?? $venue->email,
                    'restaurantName' => $venue->restaurant_name,
                    'ownerName' => $staff->name,
                    'staffName' => $staff->name,
                    'role' => $staff->role,
                    'businessType' => $venue->business_type,
                    'hasConnectedHotel' => $hasConnectedHotel,
                    'pendingHotelRequestsCount' => $pendingHotelRequestsCount,
                    'activeConnectedHotelsCount' => $activeConnectedHotelsCount,
                    'hasHotelPartnerActivity' => $activeConnectedHotelsCount > 0 || $pendingHotelRequestsCount > 0,
                    'isLive' => (bool) ($venue->is_live ?? true),
                    'setupCompleted' => (bool) ($venue->setup_completed ?? true),
                    'isStaff' => true,
                ]
            ]
        ]);
    }

    public function register(Request $request)
    {
        $rawRegSetting = \App\Models\PlatformSetting::get('allow_self_registration', true);
        if ($rawRegSetting === false || $rawRegSetting === 'false' || $rawRegSetting === 0 || $rawRegSetting === '0') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'REGISTRATION_DISABLED', 'message' => 'Self-registration is currently disabled by the platform administrator.']
            ], 403);
        }

        $request->validate([
            'restaurantName' => 'required|string|max:150',
            'ownerName' => 'required|string|max:150',
            'email' => 'required|email|max:255',
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'password' => 'required|string|min:6|max:128',
            'businessType' => 'nullable|in:RESTAURANT,HOTEL,BOTH',
            'tableCount' => 'nullable|integer|min:0|max:200',
            'roomCount' => 'nullable|integer|min:0|max:200',
            'phone' => 'nullable|string|max:50',
            'cuisine' => 'nullable|string|max:100',
            'address' => 'required|string|max:500',
            'googleMapsLink' => 'required_without:google_maps_link|nullable|url|max:1000',
            'google_maps_link' => 'required_without:googleMapsLink|nullable|url|max:1000',
            'logoUrl' => 'nullable|url|max:1000',
            'logo_url' => 'nullable|url|max:1000',
            'coverImageUrl' => 'nullable|url|max:1000',
            'cover_image_url' => 'nullable|url|max:1000',
            'logoFile' => 'nullable|file',
            'storeImageFile' => 'nullable|file',
        ]);

        $username = strtolower(trim((string) $request->input('username')));
        $email = strtolower(trim((string) $request->input('email')));
        $businessType = $request->input('businessType', 'RESTAURANT');

        $existing = Owner::whereRaw('LOWER(username) = ?', [$username])
            ->orWhereRaw('LOWER(email) = ?', [$email])
            ->first();
        if ($existing) {
            $field = strtolower((string) $existing->username) === $username ? 'Username' : 'Email';
            return response()->json([
                'success' => false,
                'error' => ['code' => 'DUPLICATE', 'message' => "{$field} already exists"]
            ], 409);
        }

        $defaultTables = (int) (SubscriptionPlan::where('tier', 'FREE')->where('business_type', 'RESTAURANT')->value('max_tables') ?? 5);
        $defaultRooms = (int) (SubscriptionPlan::where('tier', 'FREE')->where('business_type', 'HOTEL')->value('max_rooms') ?? 5);

        $freePlan = SubscriptionPlan::firstOrCreate(
            ['tier' => 'FREE', 'business_type' => $businessType],
            [
                'price' => 0.00,
                'max_tables' => $businessType === 'HOTEL' ? 0 : $defaultTables,
                'max_rooms' => $businessType === 'RESTAURANT' ? 0 : $defaultRooms,
                'features' => ['Basic QR access', "Up to {$defaultTables} tables", "Up to {$defaultRooms} rooms"],
            ]
        );

        $maxTablesCap = (int) ($freePlan->max_tables ?? 5);
        $maxRoomsCap = (int) ($freePlan->max_rooms ?? 5);
        $tableCount = (int) $request->input('tableCount', $businessType === 'HOTEL' ? 0 : min(5, $maxTablesCap > 0 ? $maxTablesCap : 5));
        $roomCount = (int) $request->input('roomCount', in_array($businessType, ['HOTEL', 'BOTH'], true) ? min(5, $maxRoomsCap > 0 ? $maxRoomsCap : 5) : 0);

        if ($maxTablesCap > 0) {
            $tableCount = min($tableCount, $maxTablesCap);
        }
        if ($maxRoomsCap > 0) {
            $roomCount = min($roomCount, $maxRoomsCap);
        }

        try {
            $logoUrl = $request->input('logoUrl') ?? $request->input('logo_url');
            if ($request->hasFile('logoFile')) {
                \App\Services\StorageService::validateImageUpload($request->file('logoFile'));
                $logoUrl = \App\Services\StorageService::uploadFile($request->file('logoFile'));
            }

            $coverImageUrl = $request->input('coverImageUrl') ?? $request->input('cover_image_url');
            if ($request->hasFile('storeImageFile')) {
                \App\Services\StorageService::validateImageUpload($request->file('storeImageFile'));
                $coverImageUrl = \App\Services\StorageService::uploadFile($request->file('storeImageFile'));
            }
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_FILE', 'message' => $e->getMessage()]
            ], 422);
        }

        $mapsLink = trim((string) ($request->input('googleMapsLink') ?? $request->input('google_maps_link')));
        $coords = \App\Services\GeoLocationService::extractCoordsFromGoogleMapsUrl($mapsLink, true);
        $slug = Owner::generateUniqueSlug((string) $request->input('restaurantName'));

        $owner = Owner::create([
            'username' => $username,
            'slug' => $slug,
            'email' => $email,
            'password_hash' => SecurityService::hashPassword($request->input('password')),
            'restaurant_name' => $request->input('restaurantName'),
            'owner_name' => $request->input('ownerName'),
            'phone' => $request->input('phone'),
            'cuisine' => $request->input('cuisine'),
            'address' => trim((string) $request->input('address')),
            'google_maps_link' => $mapsLink,
            'latitude' => $coords['latitude'] ?? null,
            'longitude' => $coords['longitude'] ?? null,
            'city' => trim((string) $request->input('city', '')) ?: null,
            'state' => trim((string) $request->input('state', '')) ?: null,
            'pincode' => trim((string) $request->input('pincode', '')) ?: null,
            'logo_url' => $logoUrl ?: null,
            'cover_image_url' => $coverImageUrl ?: null,
            'business_type' => $businessType,
            'plan_id' => $freePlan->id,
            'role' => 'RESTAURANT_OWNER',
            'is_live' => true,
            'setup_completed' => false,
            'token_version' => 1,
        ]);

        \App\Services\AuditService::log('owner.registered', $owner->id, 'owner', $owner->id, null, [
            'username' => $owner->username,
            'business_type' => $businessType,
        ], 'New venue registration', $request);

        $host = $request->getSchemeAndHttpHost();

        // Seed Tables if Restaurant or Both
        if (in_array($businessType, ['RESTAURANT', 'BOTH']) && $tableCount > 0) {
            for ($i = 1; $i <= $tableCount; $i++) {
                $orderUrl = QRService::buildTableUrl($owner->id, $i, $host);
                $qrDataUrl = QRService::generateSvgDataUri($orderUrl);

                Table::create([
                    'owner_id' => $owner->id,
                    'table_number' => $i,
                    'qr_code_data' => $orderUrl,
                    'qr_code_image_url' => $qrDataUrl,
                    'is_active' => true,
                ]);
            }
        }

        // Seed Rooms if Hotel or Both
        if (in_array($businessType, ['HOTEL', 'BOTH']) && $roomCount > 0) {
            for ($r = 101; $r < (101 + $roomCount); $r++) {
                $roomUrl = QRService::buildRoomUrl($owner->id, (string) $r, $host);
                $qrImage = QRService::generateSvgDataUri($roomUrl);

                Room::create([
                    'owner_id' => $owner->id,
                    'room_number' => (string) $r,
                    'floor' => 1,
                    'status' => 'vacant_clean',
                    'qr_code_data' => $roomUrl,
                    'qr_code_image_url' => $qrImage,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'restaurantName' => $owner->restaurant_name,
                'username' => $owner->username,
                'email' => $owner->email,
                'businessType' => $businessType,
                'message' => 'Account registered successfully',
            ]
        ], 201);
    }

    public function profile(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        if (!$user || !isset($user->id)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Unauthorized']
            ], 401);
        }

        try {
            $owner = Owner::with(['plan', 'partnerRestaurant'])->find($user->id);

            if (!$owner) {
                return response()->json(['success' => false, 'error' => ['message' => 'User not found']], 404);
            }

            $owner->syncSubscriptionExpiry();
            $expiryMeta = $owner->getSubscriptionWarningMeta();

            $isStaff = !empty($user->isStaff);
            $staffMember = null;
            if ($isStaff && !empty($user->staffId)) {
                $staffMember = StaffMember::find($user->staffId);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $owner->id,
                    'staffId' => $staffMember ? $staffMember->id : null,
                    'username' => $staffMember ? $staffMember->username : $owner->username,
                    'email' => ($staffMember && $staffMember->email) ? $staffMember->email : $owner->email,
                    'restaurantName' => $owner->restaurant_name,
                    'ownerName' => $staffMember ? $staffMember->name : $owner->owner_name,
                    'staffName' => $staffMember ? $staffMember->name : null,
                    'phone' => ($staffMember && $staffMember->phone) ? $staffMember->phone : $owner->phone,
                    'role' => $staffMember ? $staffMember->role : $owner->role,
                    'businessType' => $owner->business_type,
                    'slug' => $owner->slug,
                    'hasConnectedHotel' => $owner->hasConnectedHotel(),
                    'pendingHotelRequestsCount' => $owner->pendingHotelRequestsCount(),
                    'activeConnectedHotelsCount' => $owner->activeConnectedHotelsCount(),
                    'hasHotelPartnerActivity' => $owner->activeConnectedHotelsCount() > 0 || $owner->pendingHotelRequestsCount() > 0,
                    'isLive' => (bool) ($owner->is_live ?? true),
                    'setupCompleted' => (bool) ($owner->setup_completed ?? true),
                    'connectedHotels' => $owner->getConnectedHotels()->map(fn($h) => [
                        'id' => $h->id,
                        'name' => $h->restaurant_name,
                        'phone' => $h->phone,
                    ]),
                    'isStaff' => $isStaff,
                    'partnerRestaurant' => $owner->partnerRestaurant ? [
                        'id' => $owner->partnerRestaurant->id,
                        'name' => $owner->partnerRestaurant->restaurant_name,
                    ] : null,
                    'cuisine' => $owner->cuisine,
                    'logoUrl' => $owner->logo_url,
                    'coverImageUrl' => $owner->cover_image_url,
                    'address' => $owner->address,
                    'googleMapsLink' => $owner->google_maps_link,
                    'takeawayEnabled' => (bool) $owner->takeaway_enabled,
                    'hasPaymentKeys' => !empty($owner->razorpay_key_id) && !empty($owner->razorpay_key_secret),
                    'plan' => $owner->plan,
                    'subscriptionExpiresAt' => $expiryMeta['subscriptionExpiresAt'],
                    'billingCycle' => $expiryMeta['billingCycle'],
                    'daysRemaining' => $expiryMeta['daysRemaining'],
                    'isExpiringSoon' => $expiryMeta['isExpiringSoon'],
                ]
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Profile endpoint exception: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => ['code' => 'SERVER_ERROR', 'message' => 'Unable to load profile at this time']
            ], 500);
        }
    }

    public function changePassword(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $request->validate([
            'currentPassword' => 'required|string',
            'newPassword' => 'required|string|min:4',
        ]);

        if (!empty($user->isStaff) && !empty($user->staffId)) {
            $staff = StaffMember::find($user->staffId);
            if (!$staff) {
                return response()->json(['success' => false, 'error' => ['message' => 'Staff member not found']], 404);
            }

            $match = SecurityService::comparePassword($request->input('currentPassword'), $staff->password_hash)
                || (!empty($staff->pin) && $request->input('currentPassword') === (string) $staff->pin);

            if (!$match) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_PASSWORD', 'message' => 'Incorrect current password or PIN']
                ], 400);
            }

            $newPass = $request->input('newPassword');
            $staff->password_hash = SecurityService::hashPassword($newPass);
            if (strlen($newPass) <= 6 && ctype_digit($newPass)) {
                $staff->pin = $newPass;
            } else {
                $staff->pin = null;
            }
            $staff->save();
            \Illuminate\Support\Facades\Cache::forget("staff_active_status_{$staff->id}");

            return response()->json([
                'success' => true,
                'message' => 'Password updated successfully'
            ]);
        }

        $owner = Owner::find($user->id);
        if (!$owner || !SecurityService::comparePassword($request->input('currentPassword'), $owner->password_hash)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_PASSWORD', 'message' => 'Incorrect current password']
            ], 400);
        }

        $owner->password_hash = SecurityService::hashPassword($request->input('newPassword'));
        $owner->save();

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully'
        ]);
    }

    public function verify(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        return response()->json([
            'success' => true,
            'data' => ['valid' => true, 'user' => $user]
        ]);
    }
}
