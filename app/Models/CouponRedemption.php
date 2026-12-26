<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class CouponRedemption extends Model
{
    use HasUuids;

    protected $table = 'coupon_redemptions';

    protected $fillable = [
        'id',
        'coupon_id',
        'owner_id',
        'order_id',
        'bill_id',
        'customer_phone',
        'discount_amount',
        'redeemed_at',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'redeemed_at' => 'datetime',
    ];

    public function coupon()
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }
}
