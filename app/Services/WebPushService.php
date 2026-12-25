<?php

namespace App\Services;

use App\Jobs\SendWebPushJob;
use App\Models\PlatformSetting;
use App\Models\PushSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushService
{
    /**
     * Check whether VAPID keys are configured.
     */
    public static function isConfigured(): bool
    {
        $publicKey = (string) config('webpush.vapid.public_key', '');
        $privateKey = (string) config('webpush.vapid.private_key', '');

        return $publicKey !== '' && $privateKey !== '' && class_exists(WebPush::class);
    }

    /**
     * Public VAPID key exposed to authenticated clients for pushManager.subscribe().
     */
    public static function getPublicKey(): ?string
    {
        $key = trim((string) config('webpush.vapid.public_key', ''));
        return $key !== '' ? $key : null;
    }

    /**
     * Dispatch a Web Push notification for supported incoming restaurant/hotel events.
     * Uses WEBPUSH_DISPATCH: "terminating" (default, great for shared hosting), "sync", or "queue".
     */
    public static function dispatchForRestaurant(string $ownerId, string $event, mixed $data): void
    {
        if (!in_array($event, ['order:new', 'service:request'], true)) {
            return;
        }

        if (!self::isConfigured()) {
            return;
        }

        $payload = is_array($data) ? $data : (is_object($data) ? json_decode(json_encode($data), true) : []);
        if (!is_array($payload)) {
            return;
        }

        $mode = strtolower((string) config('webpush.dispatch', 'terminating'));

        if ($mode === 'queue') {
            try {
                SendWebPushJob::dispatch($ownerId, $event, $payload);
            } catch (\Throwable $e) {
                Log::warning('WebPush queue dispatch failed: ' . $e->getMessage());
            }
            return;
        }

        if ($mode === 'sync') {
            self::sendToRestaurantNow($ownerId, $event, $payload);
            return;
        }

        // Default: flush right after HTTP response is returned so guest orders stay instant
        app()->terminating(static function () use ($ownerId, $event, $payload): void {
            self::sendToRestaurantNow($ownerId, $event, $payload);
        });
    }

    /**
     * Send push notifications synchronously to all matching subscribed devices for a venue.
     */
    public static function sendToRestaurantNow(string $ownerId, string $event, array $payload): int
    {
        if (!self::isConfigured()) {
            return 0;
        }

        $subscriptions = self::resolveTargetSubscriptions($ownerId, $event, $payload);
        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $currency = self::resolveCurrencySymbol();
        $sent = 0;

        // Group by notification payload so each role gets the right deep-link URL
        $grouped = $subscriptions->groupBy(function (PushSubscription $sub) use ($event, $payload): string {
            return self::targetUrlForRole($event, $payload, (string) $sub->role);
        });

        $webPush = self::makeClient();
        if (!$webPush) {
            return 0;
        }

        $ttl = max(60, (int) config('webpush.ttl', 3600));
        $endpointToModel = [];

        foreach ($grouped as $targetUrl => $subs) {
            $notification = self::buildNotificationPayload($event, $payload, $targetUrl, $currency);
            $encoded = json_encode($notification, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded === false) {
                continue;
            }

            foreach ($subs as $sub) {
                $endpointToModel[$sub->endpoint] = $sub;
                try {
                    $subscription = Subscription::create([
                        'endpoint' => $sub->endpoint,
                        'publicKey' => $sub->public_key,
                        'authToken' => $sub->auth_token,
                        'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                    ]);
                    $webPush->queueNotification($subscription, $encoded, [
                        'TTL' => $ttl,
                        'urgency' => 'high',
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('WebPush queueNotification failed: ' . $e->getMessage(), [
                        'subscription_id' => $sub->id,
                    ]);
                }
            }
        }

        return self::flushAndPrune($webPush, $endpointToModel);
    }

    /**
     * Send a test notification directly to one device subscription.
     */
    public static function sendTestToSubscription(PushSubscription $sub): array
    {
        if (!self::isConfigured()) {
            return ['ok' => false, 'message' => 'Push notifications are not configured on the server yet (missing VAPID keys).'];
        }

        $webPush = self::makeClient();
        if (!$webPush) {
            return ['ok' => false, 'message' => 'Failed to initialize Web Push client.'];
        }

        $targetUrl = self::targetUrlForRole('order:new', ['orderType' => 'dine_in'], (string) $sub->role);
        $notification = [
            'title' => 'Vyora Alerts Active',
            'body' => 'Notifications are working! New orders and service calls will alert this device even when closed.',
            'icon' => '/icons/icon-192.png',
            'badge' => '/icons/badge-96.png',
            'tag' => 'vyora-test-' . time(),
            'renotify' => true,
            'requireInteraction' => false,
            'silent' => false,
            'sound' => '/audio/vyora-order-chime.wav',
            'vibrate' => [180, 90, 180],
            'data' => [
                'event' => 'test',
                'variant' => 'order',
                'url' => $targetUrl,
                'timestamp' => now()->toISOString(),
            ],
            'actions' => [
                ['action' => 'open', 'title' => 'Open Vyora'],
            ],
        ];

        $encoded = json_encode($notification, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $subscription = Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->public_key,
                'authToken' => $sub->auth_token,
                'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
            ]);

            $report = $webPush->sendOneNotification($subscription, (string) $encoded, [
                'TTL' => 300,
                'urgency' => 'high',
            ]);

            if ($report->isSuccess()) {
                $sub->last_used_at = now();
                $sub->save();
                return ['ok' => true, 'message' => 'Test notification sent!'];
            }

            if ($report->isSubscriptionExpired()) {
                $sub->delete();
                return ['ok' => false, 'expired' => true, 'message' => 'This browser subscription expired and was removed. Please re-enable alerts.'];
            }

            return ['ok' => false, 'message' => $report->getReason() ?: 'Push delivery failed.'];
        } catch (\Throwable $e) {
            Log::warning('WebPush test notification failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Unable to send test notification: ' . $e->getMessage()];
        }
    }

    /**
     * Filter venue subscriptions by role permissions and event preference toggles.
     *
     * @return Collection<int, PushSubscription>
     */
    public static function resolveTargetSubscriptions(string $ownerId, string $event, array $payload): Collection
    {
        $query = PushSubscription::where('owner_id', $ownerId);

        if ($event === 'order:new') {
            $query->where('notify_orders', true);
            $allowedRoles = ['RESTAURANT_OWNER', 'OWNER', 'MANAGER', 'WAITER', 'CASHIER', 'FRONT_DESK', 'CHEF'];
            if (self::isWaterOnlyQuickOrder($payload)) {
                $allowedRoles = array_values(array_diff($allowedRoles, ['CHEF']));
            }
            $query->whereIn('role', $allowedRoles);
        } elseif ($event === 'service:request') {
            $query->where('notify_services', true);
            $isDiningCall = !empty($payload['tableNumber']);
            $allowedRoles = $isDiningCall
                ? ['RESTAURANT_OWNER', 'OWNER', 'MANAGER', 'WAITER', 'CASHIER', 'FRONT_DESK']
                : ['RESTAURANT_OWNER', 'OWNER', 'MANAGER', 'FRONT_DESK', 'HOUSEKEEPING'];
            $query->whereIn('role', $allowedRoles);
        } else {
            return collect();
        }

        // Exclude deactivated staff subscriptions automatically
        return $query->where(function ($q) {
            $q->whereNull('staff_id')
              ->orWhereHas('staffMember', fn ($sq) => $sq->where('is_active', true));
        })->get();
    }

    /**
     * Build notification title, body, icon, badge, vibration, tag, and deep link.
     */
    public static function buildNotificationPayload(string $event, array $payload, string $targetUrl, string $currency = '₹'): array
    {
        $id = (string) ($payload['id'] ?? uniqid('vyora_', true));

        if ($event === 'service:request') {
            $isRoom = !empty($payload['roomNumber']);
            $loc = $isRoom ? ('Room #' . $payload['roomNumber']) : ('Table #' . ($payload['tableNumber'] ?? ''));
            $type = strtolower((string) ($payload['type'] ?? ''));
            $serviceName = trim((string) ($payload['serviceName'] ?? ''));

            if ($isRoom) {
                $category = ucfirst(strtolower((string) ($payload['category'] ?? 'Housekeeping')));
                $title = "{$category} Request • {$loc}";
                $body = $serviceName !== '' ? $serviceName : 'Guest requested room assistance.';
            } elseif ($type === 'water') {
                $title = "Water Requested • {$loc}";
                $body = 'Guest requested water at the table.';
            } else {
                $title = "Waiter Called • {$loc}";
                $body = $serviceName !== '' ? $serviceName : 'Guest is requesting assistance at the table.';
            }

            return [
                'title' => $title,
                'body' => $body,
                'icon' => '/icons/icon-192.png',
                'badge' => '/icons/badge-96.png',
                'tag' => "vyora-service-{$id}",
                'renotify' => true,
                'requireInteraction' => true,
                'silent' => false,
                'sound' => '/audio/vyora-service-bell.wav',
                'vibrate' => [180, 80, 180, 80, 260],
                'data' => [
                    'event' => 'service:request',
                    'variant' => 'waiter',
                    'id' => $id,
                    'url' => $targetUrl,
                    'timestamp' => now()->toISOString(),
                ],
                'actions' => [
                    ['action' => 'open', 'title' => 'View Request'],
                ],
            ];
        }

        // Default: order:new
        $orderType = strtolower((string) ($payload['orderType'] ?? 'dine_in'));
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
        $itemCount = array_reduce($items, fn (int $carry, $item) => $carry + max(1, (int) ($item['quantity'] ?? 1)), 0);
        $total = isset($payload['totalAmount']) ? (float) $payload['totalAmount'] : 0.0;
        $totalLabel = $total > 0 ? ($currency . number_format($total, 0)) : '';
        $countLabel = $itemCount > 0 ? ($itemCount . ' item' . ($itemCount === 1 ? '' : 's')) : '';

        if ($orderType === 'takeaway') {
            $token = trim((string) ($payload['pickupToken'] ?? '#TK'));
            $customer = trim((string) ($payload['customerName'] ?? 'Guest'));
            $isPaid = strtolower((string) ($payload['paymentStatus'] ?? '')) === 'paid';
            $title = ($isPaid ? 'New Paid Takeaway • ' : 'New Takeaway • ') . $token;
            $parts = array_filter([$customer, $countLabel, $totalLabel]);
        } elseif ($orderType === 'room_service') {
            $roomNum = (string) ($payload['roomNumber'] ?? '');
            $hotelName = trim((string) ($payload['hotelName'] ?? ''));
            $title = "Room Service • Room #{$roomNum}";
            $parts = array_filter([$hotelName, $countLabel, $totalLabel]);
        } else {
            $tableNum = (string) ($payload['tableNumber'] ?? '');
            $isPaid = strtolower((string) ($payload['paymentStatus'] ?? '')) === 'paid';
            $title = ($isPaid ? 'New Paid Order • ' : 'New Order • ') . "Table #{$tableNum}";
            $parts = array_filter([$countLabel, $totalLabel, ($isPaid ? 'Paid Online' : '')]);
        }

        $body = count($parts) > 0 ? implode(' • ', $parts) : 'A new order has been received.';

        return [
            'title' => $title,
            'body' => $body,
            'icon' => '/icons/icon-192.png',
            'badge' => '/icons/badge-96.png',
            'tag' => "vyora-order-{$id}",
            'renotify' => true,
            'requireInteraction' => true,
            'silent' => false,
            'sound' => '/audio/vyora-order-chime.wav',
            'vibrate' => [220, 100, 220, 100, 320],
            'data' => [
                'event' => 'order:new',
                'variant' => 'order',
                'id' => $id,
                'url' => $targetUrl,
                'timestamp' => now()->toISOString(),
            ],
            'actions' => [
                ['action' => 'open', 'title' => 'Open Orders'],
            ],
        ];
    }

    public static function targetUrlForRole(string $event, array $payload, string $role): string
    {
        $role = strtoupper($role);

        if ($event === 'service:request') {
            if (!empty($payload['roomNumber'])) {
                return '/dashboard/hotel/services';
            }
            return '/dashboard/orders';
        }

        if ($role === 'CHEF') {
            return '/dashboard/kds';
        }

        if ($role === 'HOUSEKEEPING') {
            return '/dashboard/hotel/services';
        }

        return '/dashboard/orders';
    }

    private static function isWaterOnlyQuickOrder(array $payload): bool
    {
        if (strtolower((string) ($payload['notes'] ?? '')) === 'quick water order') {
            return true;
        }
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
        if (count($items) === 0) {
            return false;
        }
        foreach ($items as $item) {
            $name = strtolower(trim((string) ($item['menuItemName'] ?? $item['name'] ?? '')));
            if (!str_contains($name, 'water')) {
                return false;
            }
        }
        return true;
    }

    private static function makeClient(): ?WebPush
    {
        try {
            $auth = [
                'VAPID' => [
                    'subject' => (string) config('webpush.vapid.subject', 'mailto:support@vyora.com'),
                    'publicKey' => (string) config('webpush.vapid.public_key', ''),
                    'privateKey' => (string) config('webpush.vapid.private_key', ''),
                ],
            ];

            $webPush = new WebPush($auth, [
                'TTL' => max(60, (int) config('webpush.ttl', 3600)),
                'urgency' => 'high',
            ]);

            $webPush->setReuseVAPIDHeaders(true);
            return $webPush;
        } catch (\Throwable $e) {
            Log::warning('WebPush client init failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @param array<string, PushSubscription> $endpointToModel
     */
    private static function flushAndPrune(WebPush $webPush, array $endpointToModel): int
    {
        $sent = 0;
        try {
            foreach ($webPush->flush() as $report) {
                $endpoint = $report->getEndpoint();
                $model = $endpointToModel[$endpoint] ?? null;

                if ($report->isSuccess()) {
                    $sent++;
                    if ($model) {
                        $model->last_used_at = now();
                        $model->save();
                    }
                } elseif ($report->isSubscriptionExpired()) {
                    if ($model) {
                        $model->delete();
                    } else {
                        PushSubscription::where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))->delete();
                    }
                } else {
                    Log::warning('WebPush delivery failed', [
                        'reason' => $report->getReason(),
                        'subscription_id' => $model?->id,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('WebPush flush failed: ' . $e->getMessage());
        }

        return $sent;
    }

    private static function resolveCurrencySymbol(): string
    {
        try {
            return (string) PlatformSetting::get('currency_symbol', '₹');
        } catch (\Throwable) {
            return '₹';
        }
    }
}
