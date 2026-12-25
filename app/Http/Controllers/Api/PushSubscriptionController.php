<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /**
     * GET /api/push/public-key
     */
    public function publicKey()
    {
        $key = WebPushService::getPublicKey();

        return response()->json([
            'success' => true,
            'data' => [
                'configured' => WebPushService::isConfigured(),
                'vapidPublicKey' => $key,
            ],
        ]);
    }

    /**
     * GET /api/push/subscriptions
     * Owners/Managers see all active devices for their venue; staff see their own devices.
     */
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $isStaff = !empty($user->isStaff) && !empty($user->staffId);
        $role = strtoupper((string) ($user->role ?? ''));

        $query = PushSubscription::where('owner_id', $user->id)
            ->with('staffMember:id,name,role')
            ->orderByDesc('updated_at');

        if ($isStaff && $role !== 'MANAGER') {
            $query->where('staff_id', $user->staffId);
        }

        $items = $query->get()->map(function (PushSubscription $sub) {
            return [
                'id' => $sub->id,
                'role' => $sub->role,
                'staffId' => $sub->staff_id,
                'staffName' => $sub->staffMember?->name,
                'deviceLabel' => $sub->device_label ?: self::labelFromUserAgent($sub->user_agent),
                'endpointHash' => $sub->endpoint_hash,
                'notifyOrders' => (bool) $sub->notify_orders,
                'notifyServices' => (bool) $sub->notify_services,
                'lastUsedAt' => $sub->last_used_at?->toISOString(),
                'createdAt' => $sub->created_at?->toISOString(),
                'updatedAt' => $sub->updated_at?->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    /**
     * POST /api/push/subscribe
     */
    public function store(Request $request)
    {
        $user = $request->attributes->get('auth_user');

        $validated = $request->validate([
            'endpoint' => 'required|url|max:2000',
            'keys' => 'required|array',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
            'contentEncoding' => 'nullable|string|max:32',
            'deviceLabel' => 'nullable|string|max:120',
            'notifyOrders' => 'nullable|boolean',
            'notifyServices' => 'nullable|boolean',
        ]);

        $endpoint = trim($validated['endpoint']);
        $hash = PushSubscription::hashEndpoint($endpoint);
        $isStaff = !empty($user->isStaff) && !empty($user->staffId);
        $role = strtoupper((string) ($user->role ?? ($isStaff ? 'WAITER' : 'RESTAURANT_OWNER')));
        $userAgent = substr((string) $request->userAgent(), 0, 255);
        $deviceLabel = trim((string) ($validated['deviceLabel'] ?? '')) ?: self::labelFromUserAgent($userAgent);

        $sub = PushSubscription::updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'owner_id' => $user->id,
                'staff_id' => $isStaff ? $user->staffId : null,
                'role' => $role,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['contentEncoding'] ?? 'aes128gcm',
                'device_label' => $deviceLabel,
                'user_agent' => $userAgent ?: null,
                'notify_orders' => $validated['notifyOrders'] ?? true,
                'notify_services' => $validated['notifyServices'] ?? true,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Device alerts enabled!',
            'data' => [
                'id' => $sub->id,
                'role' => $sub->role,
                'deviceLabel' => $sub->device_label,
                'endpointHash' => $sub->endpoint_hash,
                'notifyOrders' => (bool) $sub->notify_orders,
                'notifyServices' => (bool) $sub->notify_services,
            ],
        ], 201);
    }

    /**
     * DELETE /api/push/unsubscribe
     */
    public function destroy(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $isStaff = !empty($user->isStaff) && !empty($user->staffId);
        $role = strtoupper((string) ($user->role ?? ''));

        $endpoint = trim((string) $request->input('endpoint', ''));
        $id = trim((string) $request->input('id', ''));

        if ($endpoint === '' && $id === '') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MISSING_IDENTIFIER', 'message' => 'Endpoint or subscription ID is required.'],
            ], 400);
        }

        $query = PushSubscription::where('owner_id', $user->id);
        if ($isStaff && $role !== 'MANAGER') {
            $query->where('staff_id', $user->staffId);
        }

        if ($id !== '') {
            $query->where('id', $id);
        } else {
            $query->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint));
        }

        $deleted = $query->delete();

        return response()->json([
            'success' => true,
            'data' => ['deleted' => $deleted],
            'message' => $deleted > 0 ? 'Device alerts disabled.' : 'Subscription not found.',
        ]);
    }

    /**
     * POST /api/push/test
     */
    public function test(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $endpoint = trim((string) $request->input('endpoint', ''));

        $query = PushSubscription::where('owner_id', $user->id);
        if (!empty($user->isStaff) && !empty($user->staffId)) {
            $query->where('staff_id', $user->staffId);
        }

        $sub = $endpoint !== ''
            ? $query->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))->first()
            : $query->orderByDesc('updated_at')->first();

        if (!$sub) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_SUBSCRIBED', 'message' => 'Enable alerts on this device first before sending a test.'],
            ], 404);
        }

        $result = WebPushService::sendTestToSubscription($sub);
        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => !empty($result['expired']) ? 'SUBSCRIPTION_EXPIRED' : 'PUSH_FAILED',
                    'message' => $result['message'] ?? 'Test notification failed.',
                ],
            ], !empty($result['expired']) ? 410 : 502);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
        ]);
    }

    private static function labelFromUserAgent(?string $ua): string
    {
        $ua = (string) $ua;
        if ($ua === '') {
            return 'Registered Device';
        }

        $os = 'Device';
        if (str_contains($ua, 'iPhone')) {
            $os = 'iPhone';
        } elseif (str_contains($ua, 'iPad')) {
            $os = 'iPad';
        } elseif (str_contains($ua, 'Android')) {
            $os = 'Android';
        } elseif (str_contains($ua, 'Windows')) {
            $os = 'Windows PC';
        } elseif (str_contains($ua, 'Macintosh')) {
            $os = 'Mac';
        } elseif (str_contains($ua, 'Linux')) {
            $os = 'Linux';
        }

        $browser = 'Browser';
        if (str_contains($ua, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/')) {
            $browser = 'Chrome';
        } elseif (str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/')) {
            $browser = 'Firefox';
        } elseif (str_contains($ua, 'Safari/')) {
            $browser = 'Safari';
        }

        return "{$browser} on {$os}";
    }
}
