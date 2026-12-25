<?php

namespace Tests\Feature;

use App\Models\Owner;
use App\Models\PushSubscription;
use App\Models\StaffMember;
use App\Services\SecurityService;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(string $username = 'spicehub', string $businessType = 'BOTH'): Owner
    {
        return Owner::create([
            'username' => $username,
            'email' => "{$username}@example.com",
            'password_hash' => SecurityService::hashPassword('demo123'),
            'restaurant_name' => ucfirst($username),
            'owner_name' => 'Test Owner',
            'role' => 'RESTAURANT_OWNER',
            'business_type' => $businessType,
            'subscription_status' => 'active',
        ]);
    }

    private function ownerHeaders(Owner $owner): array
    {
        $token = SecurityService::generateJwtToken([
            'id' => $owner->id,
            'username' => $owner->username,
            'email' => $owner->email,
            'role' => $owner->role,
            'businessType' => $owner->business_type,
            'isStaff' => false,
        ]);

        return [
            'Authorization' => "Bearer {$token}",
            'Accept' => 'application/json',
        ];
    }

    private function staffHeaders(Owner $owner, StaffMember $staff): array
    {
        $token = SecurityService::generateJwtToken([
            'id' => $owner->id,
            'venueId' => $owner->id,
            'staffId' => $staff->id,
            'username' => $staff->username,
            'email' => $staff->email ?? $owner->email,
            'role' => $staff->role,
            'businessType' => $owner->business_type,
            'isStaff' => true,
        ]);

        return [
            'Authorization' => "Bearer {$token}",
            'Accept' => 'application/json',
        ];
    }

    public function test_public_key_endpoint_returns_configuration_status(): void
    {
        $owner = $this->createOwner();
        config(['webpush.vapid.public_key' => 'test-public-key', 'webpush.vapid.private_key' => 'test-private-key']);

        $res = $this->getJson('/api/push/public-key', $this->ownerHeaders($owner));

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.configured', true)
            ->assertJsonPath('data.vapidPublicKey', 'test-public-key');
    }

    public function test_owner_and_staff_can_subscribe_upsert_list_and_unsubscribe(): void
    {
        $owner = $this->createOwner();
        $chef = StaffMember::create([
            'owner_id' => $owner->id,
            'name' => 'Chef Suresh',
            'username' => 'chef_suresh',
            'password_hash' => SecurityService::hashPassword('1234'),
            'role' => 'CHEF',
            'is_active' => true,
        ]);

        $ownerEndpoint = 'https://fcm.googleapis.com/fcm/send/owner-' . Str::random(12);
        $chefEndpoint = 'https://fcm.googleapis.com/fcm/send/chef-' . Str::random(12);

        // Subscribe owner twice (idempotent upsert)
        $this->postJson('/api/push/subscribe', [
            'endpoint' => $ownerEndpoint,
            'keys' => ['p256dh' => 'key-1', 'auth' => 'auth-1'],
            'deviceLabel' => 'Owner Phone',
            'notifyOrders' => true,
            'notifyServices' => true,
        ], $this->ownerHeaders($owner))->assertCreated();

        $this->postJson('/api/push/subscribe', [
            'endpoint' => $ownerEndpoint,
            'keys' => ['p256dh' => 'key-updated', 'auth' => 'auth-updated'],
            'deviceLabel' => 'Owner Phone Updated',
            'notifyOrders' => true,
            'notifyServices' => false,
        ], $this->ownerHeaders($owner))->assertCreated();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', [
            'owner_id' => $owner->id,
            'device_label' => 'Owner Phone Updated',
            'notify_services' => false,
        ]);

        // Subscribe chef
        $this->postJson('/api/push/subscribe', [
            'endpoint' => $chefEndpoint,
            'keys' => ['p256dh' => 'key-c', 'auth' => 'auth-c'],
            'deviceLabel' => 'Kitchen Tablet',
        ], $this->staffHeaders($owner, $chef))->assertCreated();

        // Owner sees both devices
        $this->getJson('/api/push/subscriptions', $this->ownerHeaders($owner))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Chef sees only their own device
        $this->getJson('/api/push/subscriptions', $this->staffHeaders($owner, $chef))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'CHEF');

        // Unsubscribe chef
        $this->deleteJson('/api/push/unsubscribe', [
            'endpoint' => $chefEndpoint,
        ], $this->staffHeaders($owner, $chef))
            ->assertOk()
            ->assertJsonPath('data.deleted', 1);

        $this->assertDatabaseCount('push_subscriptions', 1);
    }

    public function test_tenant_isolation_prevents_deleting_another_venues_subscription(): void
    {
        $ownerA = $this->createOwner('venue_a');
        $ownerB = $this->createOwner('venue_b');

        $subA = PushSubscription::create([
            'owner_id' => $ownerA->id,
            'role' => 'RESTAURANT_OWNER',
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/a-' . Str::random(10),
            'endpoint_hash' => PushSubscription::hashEndpoint('https://fcm.googleapis.com/fcm/send/a-fixed'),
            'public_key' => 'k',
            'auth_token' => 'a',
        ]);

        $this->deleteJson('/api/push/unsubscribe', ['id' => $subA->id], $this->ownerHeaders($ownerB))
            ->assertOk()
            ->assertJsonPath('data.deleted', 0);

        $this->assertDatabaseHas('push_subscriptions', ['id' => $subA->id]);
    }

    public function test_role_filtering_and_water_order_exclusion_for_push_recipients(): void
    {
        $owner = $this->createOwner('grandhotel', 'BOTH');
        $chef = StaffMember::create([
            'owner_id' => $owner->id,
            'name' => 'Chef',
            'username' => 'chef1',
            'password_hash' => SecurityService::hashPassword('1234'),
            'role' => 'CHEF',
            'is_active' => true,
        ]);
        $hk = StaffMember::create([
            'owner_id' => $owner->id,
            'name' => 'Housekeeping',
            'username' => 'hk1',
            'password_hash' => SecurityService::hashPassword('1234'),
            'role' => 'HOUSEKEEPING',
            'is_active' => true,
        ]);

        foreach ([
            ['staff_id' => null, 'role' => 'RESTAURANT_OWNER', 'ep' => 'https://example.com/1'],
            ['staff_id' => $chef->id, 'role' => 'CHEF', 'ep' => 'https://example.com/2'],
            ['staff_id' => $hk->id, 'role' => 'HOUSEKEEPING', 'ep' => 'https://example.com/3'],
        ] as $row) {
            PushSubscription::create([
                'owner_id' => $owner->id,
                'staff_id' => $row['staff_id'],
                'role' => $row['role'],
                'endpoint' => $row['ep'],
                'endpoint_hash' => PushSubscription::hashEndpoint($row['ep']),
                'public_key' => 'pk',
                'auth_token' => 'at',
                'notify_orders' => true,
                'notify_services' => true,
            ]);
        }

        // Regular dine-in order notifies owner + chef, NOT housekeeping
        $orderTargets = WebPushService::resolveTargetSubscriptions($owner->id, 'order:new', [
            'orderType' => 'dine_in',
            'tableNumber' => 4,
            'items' => [['menuItemName' => 'Paneer Tikka', 'quantity' => 1]],
        ])->pluck('role')->sort()->values()->all();
        $this->assertSame(['CHEF', 'RESTAURANT_OWNER'], $orderTargets);

        // Water-only quick order skips chef
        $waterTargets = WebPushService::resolveTargetSubscriptions($owner->id, 'order:new', [
            'orderType' => 'dine_in',
            'notes' => 'Quick water order',
            'items' => [['menuItemName' => 'Mineral Water', 'quantity' => 1]],
        ])->pluck('role')->sort()->values()->all();
        $this->assertSame(['RESTAURANT_OWNER'], $waterTargets);

        // Hotel room housekeeping request notifies owner + housekeeping, NOT chef
        $hkTargets = WebPushService::resolveTargetSubscriptions($owner->id, 'service:request', [
            'roomNumber' => '204',
            'category' => 'housekeeping',
            'serviceName' => 'Extra Towels',
        ])->pluck('role')->sort()->values()->all();
        $this->assertSame(['HOUSEKEEPING', 'RESTAURANT_OWNER'], $hkTargets);
    }

    public function test_missing_vapid_keys_never_breaks_dispatch(): void
    {
        config(['webpush.vapid.public_key' => '', 'webpush.vapid.private_key' => '']);
        $this->assertFalse(WebPushService::isConfigured());
        $this->assertSame(0, WebPushService::sendToRestaurantNow('00000000-0000-0000-0000-000000000000', 'order:new', []));
    }
}
