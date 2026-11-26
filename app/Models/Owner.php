<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Owner extends Model
{
    use HasUuids;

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
        'show_on_landing',
        'cuisine',
        'address',
        'google_maps_link',
        'takeaway_enabled',
        'razorpay_key_id',
        'razorpay_key_secret',
        'upi_id',
    ];

    protected $hidden = [
        'password_hash',
        'razorpay_key_secret',
    ];

    protected $casts = [
        'show_on_landing' => 'boolean',
        'takeaway_enabled' => 'boolean',
    ];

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
