<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Owner;

class SettingsController extends Controller
{
    /**
     * GET /api/settings/venue
     * Returns venue settings including address, takeaway toggle, and payment keys status.
     */
    public function getVenue(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);

        if (!$owner) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']
            ], 404);
        }

        $hasKeys = !empty($owner->razorpay_key_id) && !empty($owner->razorpay_key_secret);
        $maskedKeyId = '';
        if (!empty($owner->razorpay_key_id)) {
            $len = strlen($owner->razorpay_key_id);
            $maskedKeyId = $len > 8 ? substr($owner->razorpay_key_id, 0, 8) . '...' . substr($owner->razorpay_key_id, -4) : $owner->razorpay_key_id;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'restaurantName' => $owner->restaurant_name,
                'ownerName' => $owner->owner_name,
                'email' => $owner->email,
                'phone' => $owner->phone,
                'cuisine' => $owner->cuisine,
                'username' => $owner->username,
                'businessType' => $owner->business_type,
                'logoUrl' => $owner->logo_url ?: '',
                'coverImageUrl' => $owner->cover_image_url ?: '',
                'address' => $owner->address ?: '',
                'googleMapsLink' => $owner->google_maps_link ?: '',
                'latitude' => $owner->latitude,
                'longitude' => $owner->longitude,
                'slug' => $owner->slug ?: '',
                'description' => $owner->description ?: '',
                'city' => $owner->city ?: '',
                'state' => $owner->state ?: '',
                'country' => $owner->country ?: 'India',
                'pincode' => $owner->pincode ?: '',
                'secondaryPhone' => $owner->secondary_phone ?: '',
                'website' => $owner->website ?: '',
                'panNumber' => $owner->pan_number ?: '',
                'tradeLicense' => $owner->trade_license ?: '',
                'operatingHours' => $owner->operating_hours,
                'is24Hours' => (bool) $owner->is_24_hours,
                'acceptsWalkins' => (bool) ($owner->accepts_walkins ?? true),
                'acceptsReservations' => (bool) $owner->accepts_reservations,
                'isLive' => (bool) ($owner->is_live ?? true),
                'setupCompleted' => (bool) ($owner->setup_completed ?? true),
                'isVerified' => (bool) $owner->is_verified,
                'settings' => $owner->settings ?? [],
                'takeawayEnabled' => (bool) $owner->takeaway_enabled,
                'upiId' => $owner->upi_id ?: '',
                'gstin' => $owner->gstin ?: '',
                'fssaiNumber' => $owner->fssai_number ?: '',
                'taxRate' => (float) ($owner->tax_rate ?? 0),
                'hasRazorpayKeys' => $hasKeys,
                'razorpayKeyId' => $maskedKeyId,
                'rawKeyId' => $owner->razorpay_key_id ?: '',
            ]
        ]);
    }

    private function isValidMediaUrl(?string $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        // Accept safe relative local upload paths
        if (str_starts_with($value, '/uploads/') && !str_contains($value, '..')) {
            return true;
        }
        // Accept valid http/https URLs
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
            return in_array($scheme, ['http', 'https'], true);
        }
        return false;
    }

    /**
     * PUT /api/settings/venue
     * Updates venue profile, brand visuals, location/address, tax info, and restaurant's own Razorpay keys.
     */
    public function updateVenue(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);

        if (!$owner) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']
            ], 404);
        }

        $validated = $request->validate([
            'logo_url' => 'nullable|string|max:1000',
            'cover_image_url' => 'nullable|string|max:1000',
            'restaurant_name' => 'nullable|string|max:255',
            'restaurantName' => 'nullable|string|max:255',
            'owner_name' => 'nullable|string|max:255',
            'ownerName' => 'nullable|string|max:255',
            'cuisine' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'google_maps_link' => 'nullable|string|max:1000',
            'googleMapsLink' => 'nullable|string|max:1000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => 'nullable|string|max:2000',
            'city' => 'nullable|string|max:120',
            'state' => 'nullable|string|max:120',
            'country' => 'nullable|string|max:120',
            'pincode' => 'nullable|string|max:20',
            'secondary_phone' => 'nullable|string|max:50',
            'website' => 'nullable|string|max:500',
            'pan_number' => 'nullable|string|max:32',
            'trade_license' => 'nullable|string|max:64',
            'operating_hours' => 'nullable|array',
            'is_24_hours' => 'nullable|boolean',
            'accepts_walkins' => 'nullable|boolean',
            'accepts_reservations' => 'nullable|boolean',
            'settings' => 'nullable|array',
            'upi_id' => 'nullable|string|max:150',
            'upiId' => 'nullable|string|max:150',
            'gstin' => 'nullable|string|max:32',
            'fssai_number' => 'nullable|string|max:32',
            'fssaiNumber' => 'nullable|string|max:32',
            'tax_rate' => 'nullable|numeric|min:0|max:50',
            'taxRate' => 'nullable|numeric|min:0|max:50',
            'razorpay_key_id' => 'nullable|string|max:255',
            'razorpay_key_secret' => 'nullable|string|max:255',
        ]);

        if (array_key_exists('logo_url', $validated)) {
            $logoVal = trim((string) $validated['logo_url']);
            if (!$this->isValidMediaUrl($logoVal)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_LOGO_URL', 'message' => 'Logo URL must be a valid http(s) URL or an uploaded /uploads/ path.']
                ], 422);
            }
            $owner->logo_url = $logoVal ?: null;
        }

        if (array_key_exists('cover_image_url', $validated)) {
            $coverVal = trim((string) $validated['cover_image_url']);
            if (!$this->isValidMediaUrl($coverVal)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_COVER_URL', 'message' => 'Cover / Banner URL must be a valid http(s) URL or an uploaded /uploads/ path.']
                ], 422);
            }
            $owner->cover_image_url = $coverVal ?: null;
        }

        $restName = $validated['restaurant_name'] ?? $validated['restaurantName'] ?? null;
        if ($restName !== null && trim($restName) !== '') {
            $owner->restaurant_name = trim($restName);
        }

        $ownerName = $validated['owner_name'] ?? $validated['ownerName'] ?? null;
        if ($ownerName !== null) {
            $owner->owner_name = trim($ownerName) ?: null;
        }

        if (array_key_exists('cuisine', $validated)) {
            $owner->cuisine = trim((string) $validated['cuisine']) ?: null;
        }

        if (array_key_exists('phone', $validated)) {
            $owner->phone = trim((string) $validated['phone']) ?: null;
        }

        if (array_key_exists('address', $validated)) {
            $owner->address = trim((string) $validated['address']) ?: null;
        }

        $mapsLink = $validated['google_maps_link'] ?? $validated['googleMapsLink'] ?? null;
        if ($mapsLink !== null) {
            $owner->google_maps_link = trim((string) $mapsLink) ?: null;
            if (!empty($owner->google_maps_link)) {
                $coords = \App\Services\GeoLocationService::extractCoordsFromGoogleMapsUrl($owner->google_maps_link, true);
                if ($coords) {
                    $owner->latitude = $coords['latitude'];
                    $owner->longitude = $coords['longitude'];
                }
            }
        }
        if (array_key_exists('latitude', $validated) && $validated['latitude'] !== null) {
            $owner->latitude = (float) $validated['latitude'];
        }
        if (array_key_exists('longitude', $validated) && $validated['longitude'] !== null) {
            $owner->longitude = (float) $validated['longitude'];
        }
        foreach (['description', 'city', 'state', 'country', 'pincode', 'secondary_phone', 'website', 'pan_number', 'trade_license'] as $profileCol) {
            if (array_key_exists($profileCol, $validated)) {
                $owner->{$profileCol} = trim((string) ($validated[$profileCol] ?? '')) ?: null;
            }
        }
        if (array_key_exists('operating_hours', $validated)) {
            $owner->operating_hours = $validated['operating_hours'];
        }
        foreach (['is_24_hours', 'accepts_walkins', 'accepts_reservations'] as $boolCol) {
            if (array_key_exists($boolCol, $validated)) {
                $owner->{$boolCol} = (bool) $validated[$boolCol];
            }
        }
        if (array_key_exists('settings', $validated) && is_array($validated['settings'])) {
            $existing = is_array($owner->settings) ? $owner->settings : [];
            $owner->settings = array_replace_recursive($existing, $validated['settings']);
        }

        $upiId = $validated['upi_id'] ?? $validated['upiId'] ?? null;
        if ($upiId !== null) {
            $owner->upi_id = trim((string) $upiId) ?: null;
        }

        if (array_key_exists('gstin', $validated)) {
            $owner->gstin = strtoupper(trim((string) $validated['gstin'])) ?: null;
        }

        $fssai = $validated['fssai_number'] ?? $validated['fssaiNumber'] ?? null;
        if ($fssai !== null) {
            $owner->fssai_number = trim((string) $fssai) ?: null;
        }

        $taxRate = $validated['tax_rate'] ?? $validated['taxRate'] ?? null;
        if ($taxRate !== null) {
            $owner->tax_rate = round((float) $taxRate, 2);
        }

        // Update or clear Razorpay credentials safely (prevent mismatched key_id + old secret)
        $hasKeyIdInput = array_key_exists('razorpay_key_id', $validated);
        $hasSecretInput = array_key_exists('razorpay_key_secret', $validated);
        $nextKeyId = $hasKeyIdInput ? trim((string) ($validated['razorpay_key_id'] ?? '')) : null;
        $nextSecret = $hasSecretInput ? trim((string) ($validated['razorpay_key_secret'] ?? '')) : null;
        $isMaskedSecret = $nextSecret !== null && $nextSecret !== '' && (str_contains($nextSecret, '•') || preg_match('/^\*{4,}/', $nextSecret) === 1);

        if ($isMaskedSecret) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_KEY_SECRET', 'message' => 'Please enter your actual Razorpay Key Secret rather than a masked placeholder.']
            ], 422);
        }

        if ($hasKeyIdInput && $nextKeyId === '') {
            // Explicitly disconnected Razorpay
            $owner->razorpay_key_id = null;
            $owner->razorpay_key_secret = null;
        } elseif ($hasKeyIdInput && $nextKeyId !== '') {
            if (!str_starts_with($nextKeyId, 'rzp_test_') && !str_starts_with($nextKeyId, 'rzp_live_')) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_KEY_ID', 'message' => 'Razorpay Key ID must start with rzp_live_ or rzp_test_.']
                ], 422);
            }

            $keyChanged = $nextKeyId !== (string) ($owner->razorpay_key_id ?? '');
            if (($keyChanged || empty($owner->razorpay_key_secret)) && empty($nextSecret)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'KEY_SECRET_REQUIRED', 'message' => 'Please enter your Razorpay Key Secret alongside the Key ID.']
                ], 422);
            }

            $effectiveSecret = !empty($nextSecret) ? $nextSecret : (string) $owner->razorpay_key_secret;
            if ($nextKeyId === $effectiveSecret) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_KEY_SECRET', 'message' => 'Key ID and Key Secret cannot be identical.']
                ], 422);
            }

            $owner->razorpay_key_id = $nextKeyId;
            if (!empty($nextSecret)) {
                $owner->razorpay_key_secret = $nextSecret;
            }
        } elseif (!empty($nextSecret)) {
            if (empty($owner->razorpay_key_id)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'KEY_ID_REQUIRED', 'message' => 'Please enter your Razorpay Key ID before saving the Key Secret.']
                ], 422);
            }
            if ($nextSecret === $owner->razorpay_key_id) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_KEY_SECRET', 'message' => 'Key ID and Key Secret cannot be identical.']
                ], 422);
            }
            $owner->razorpay_key_secret = $nextSecret;
        }

        $owner->save();

        \App\Services\AuditService::log('settings.venue_updated', $owner->id, 'owner', $owner->id, null, [
            'updated_fields' => array_keys($validated),
        ], null, $request);

        return response()->json([
            'success' => true,
            'message' => 'Venue settings updated successfully',
            'data' => [
                'logoUrl' => $owner->logo_url ?: '',
                'coverImageUrl' => $owner->cover_image_url ?: '',
                'address' => $owner->address,
                'googleMapsLink' => $owner->google_maps_link,
                'latitude' => $owner->latitude,
                'longitude' => $owner->longitude,
                'gstin' => $owner->gstin ?: '',
                'fssaiNumber' => $owner->fssai_number ?: '',
                'taxRate' => (float) ($owner->tax_rate ?? 0),
                'takeawayEnabled' => (bool) $owner->takeaway_enabled,
                'hasRazorpayKeys' => !empty($owner->razorpay_key_id) && !empty($owner->razorpay_key_secret),
                'isLive' => (bool) ($owner->is_live ?? true),
                'setupCompleted' => (bool) ($owner->setup_completed ?? true),
            ]
        ]);
    }

    /**
     * PUT /api/settings/go-live
     */
    public function goLive(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']], 404);
        }

        $next = $request->has('isLive') ? (bool) $request->input('isLive') : !$owner->is_live;
        $owner->is_live = $next;
        $owner->save();

        \App\Services\AuditService::log('settings.go_live_toggled', $owner->id, 'owner', $owner->id, null, ['is_live' => $next], null, $request);

        return response()->json([
            'success' => true,
            'data' => ['isLive' => (bool) $owner->is_live],
            'message' => $next ? 'Your venue is now LIVE for guests.' : 'Your venue is temporarily paused.',
        ]);
    }

    /**
     * POST /api/settings/setup-complete
     */
    public function completeSetup(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $owner = Owner::find($user->id);
        if (!$owner) {
            return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Venue not found']], 404);
        }

        $owner->setup_completed = true;
        if ($request->has('goLive')) {
            $owner->is_live = (bool) $request->input('goLive');
        }
        $owner->save();

        return response()->json([
            'success' => true,
            'data' => ['setupCompleted' => true, 'isLive' => (bool) $owner->is_live],
            'message' => 'Setup wizard completed!',
        ]);
    }
}
