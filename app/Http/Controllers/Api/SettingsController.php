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
                'takeawayEnabled' => (bool) $owner->takeaway_enabled,
                'upiId' => $owner->upi_id ?: '',
                'hasRazorpayKeys' => $hasKeys,
                'razorpayKeyId' => $maskedKeyId,
                'rawKeyId' => $owner->razorpay_key_id ?: '',
            ]
        ]);
    }

    /**
     * PUT /api/settings/venue
     * Updates venue profile, brand visuals, location/address, and restaurant's own Razorpay keys.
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
            'logo_url' => 'nullable|string',
            'cover_image_url' => 'nullable|string',
            'restaurant_name' => 'nullable|string|max:255',
            'restaurantName' => 'nullable|string|max:255',
            'owner_name' => 'nullable|string|max:255',
            'ownerName' => 'nullable|string|max:255',
            'cuisine' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'google_maps_link' => 'nullable|string|max:1000',
            'googleMapsLink' => 'nullable|string|max:1000',
            'upi_id' => 'nullable|string|max:150',
            'upiId' => 'nullable|string|max:150',
            'razorpay_key_id' => 'nullable|string|max:255',
            'razorpay_key_secret' => 'nullable|string|max:255',
        ]);

        if (array_key_exists('logo_url', $validated)) {
            $owner->logo_url = trim((string) $validated['logo_url']) ?: null;
        }

        if (array_key_exists('cover_image_url', $validated)) {
            $owner->cover_image_url = trim((string) $validated['cover_image_url']) ?: null;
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
        }

        $upiId = $validated['upi_id'] ?? $validated['upiId'] ?? null;
        if ($upiId !== null) {
            $owner->upi_id = trim((string) $upiId) ?: null;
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

        return response()->json([
            'success' => true,
            'message' => 'Venue settings updated successfully',
            'data' => [
                'address' => $owner->address,
                'googleMapsLink' => $owner->google_maps_link,
                'takeawayEnabled' => (bool) $owner->takeaway_enabled,
                'hasRazorpayKeys' => !empty($owner->razorpay_key_id) && !empty($owner->razorpay_key_secret),
            ]
        ]);
    }
}
