<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Owner extends Model
{
    use HasUuids;

    protected static function booted(): void
    {
        $invalidate = static function (self $owner): void {
            if ($owner->id) {
                \Illuminate\Support\Facades\Cache::forget("takeaway_menu_v1_{$owner->id}");
            }
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected $table = 'owners';

    protected $fillable = [
        'id',
        'username',
        'email',
        'password_hash',
        'restaurant_name',
        'logo_url',
        'cover_image_url',
        'owner_name',
        'phone',
        'role',
        'business_type', // RESTAURANT, HOTEL, BOTH
        'plan_id',
        'partner_restaurant_id',
        'subscription_status',
        'subscription_expires_at',
        'billing_cycle',
        'show_on_landing',
        'cuisine',
        'address',
        'google_maps_link',
        'takeaway_enabled',
        'razorpay_key_id',
        'razorpay_key_secret',
        'upi_id',
        'gstin',
        'fssai_number',
        'tax_rate',
    ];

    protected $hidden = [
        'password_hash',
        'razorpay_key_secret',
    ];

    protected $casts = [
        'show_on_landing' => 'boolean',
        'takeaway_enabled' => 'boolean',
        'subscription_expires_at' => 'datetime',
        'tax_rate' => 'decimal:2',
    ];

    /**
     * Automatically fall back to the matching FREE plan if a paid subscription has expired.
     */
    public function syncSubscriptionExpiry(): bool
    {
        if (!$this->subscription_expires_at || !$this->subscription_expires_at->isPast()) {
            return false;
        }

        $currentPlan = $this->relationLoaded('plan') ? $this->plan : $this->plan()->first();
        if (!$currentPlan || (float) $currentPlan->price <= 0) {
            return false;
        }

        $targetBiz = $this->business_type === 'BOTH' ? 'COMBO' : ($this->business_type ?: 'RESTAURANT');
        $freePlan = SubscriptionPlan::where('tier', 'FREE')
            ->where('business_type', $targetBiz)
            ->first()
            ?? SubscriptionPlan::where('tier', 'FREE')
                ->where('price', '<=', 0)
                ->orderBy('price', 'asc')
                ->first();

        if (!$freePlan) {
            return false;
        }

        $previousTier = $currentPlan->tier;
        $this->plan_id = $freePlan->id;
        $this->subscription_status = 'active';
        $this->subscription_expires_at = null;
        $this->billing_cycle = null;
        $this->save();

        $this->setRelation('plan', $freePlan);
        \Illuminate\Support\Facades\Cache::forget("owner_account_status_{$this->id}");

        \Illuminate\Support\Facades\Log::info('Subscription expired; auto-downgraded to FREE plan', [
            'owner_id' => $this->id,
            'owner_username' => $this->username,
            'previous_tier' => $previousTier,
            'fallback_plan_id' => $freePlan->id,
        ]);

        return true;
    }

    /**
     * Return expiry metadata for dashboard warning popups (last 7 days before expiry).
     */
    public function getSubscriptionWarningMeta(): array
    {
        $currentPlan = $this->relationLoaded('plan') ? $this->plan : $this->plan()->first();
        $isPaidPlan = $currentPlan && (float) $currentPlan->price > 0;

        if (!$isPaidPlan || !$this->subscription_expires_at || $this->subscription_expires_at->isPast()) {
            return [
                'subscriptionExpiresAt' => null,
                'billingCycle' => $this->billing_cycle,
                'daysRemaining' => null,
                'isExpiringSoon' => false,
            ];
        }

        $daysRemaining = (int) max(0, now()->startOfDay()->diffInDays($this->subscription_expires_at->copy()->startOfDay(), false));

        return [
            'subscriptionExpiresAt' => $this->subscription_expires_at->toIso8601String(),
            'billingCycle' => $this->billing_cycle,
            'daysRemaining' => $daysRemaining,
            'isExpiringSoon' => $daysRemaining <= 7,
        ];
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function partnerRestaurant()
    {
        return $this->belongsTo(Owner::class, 'partner_restaurant_id');
    }

    public function partnerRestaurants()
    {
        return $this->belongsToMany(
            Owner::class,
            'hotel_partner_restaurants',
            'hotel_id',
            'restaurant_id'
        )->withPivot('is_active')->withTimestamps();
    }

    public function partnerHotels()
    {
        return $this->belongsToMany(
            Owner::class,
            'hotel_partner_restaurants',
            'restaurant_id',
            'hotel_id'
        )->withPivot('is_active')->withTimestamps();
    }

    public function hasConnectedHotel(): bool
    {
        if (in_array($this->business_type, ['HOTEL', 'BOTH'])) {
            return true;
        }

        $pivotExists = \Illuminate\Support\Facades\DB::table('hotel_partner_restaurants')
            ->where('restaurant_id', $this->id)
            ->where('is_active', true)
            ->exists();

        $directExists = self::where('partner_restaurant_id', $this->id)->exists();

        return $pivotExists || $directExists;
    }

    public function getConnectedHotels()
    {
        if (in_array($this->business_type, ['HOTEL', 'BOTH'])) {
            return collect([]);
        }

        $fromPivot = $this->partnerHotels()->wherePivot('is_active', true)->get();
        $fromDirect = self::where('partner_restaurant_id', $this->id)->get();
        return $fromPivot->merge($fromDirect)->unique('id')->values();
    }

    public function tables()
    {
        return $this->hasMany(Table::class, 'owner_id');
    }

    public function rooms()
    {
        return $this->hasMany(Room::class, 'owner_id');
    }

    public function roomCategories()
    {
        return $this->hasMany(RoomCategory::class, 'owner_id');
    }

    public function guests()
    {
        return $this->hasMany(Guest::class, 'owner_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'owner_id');
    }

    public function hotelServiceRequests()
    {
        return $this->hasMany(HotelServiceRequest::class, 'owner_id');
    }

    public function menuCategories()
    {
        return $this->hasMany(MenuCategory::class, 'owner_id');
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class, 'owner_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'owner_id');
    }

    public function hotelRoomOrders()
    {
        return $this->hasMany(Order::class, 'hotel_id');
    }
}
