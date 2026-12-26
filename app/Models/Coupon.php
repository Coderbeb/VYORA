<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'coupons';

    protected $fillable = [
        'id',
        'owner_id',
        'code',
        'description',
        'discount_type', // percent, flat
        'discount_value',
        'min_order_value',
        'max_discount_amount',
        'valid_from',
        'valid_until',
        'usage_limit',
        'used_count',
        'per_user_limit',
        'applicable_on', // all, categories, items
        'applicable_ids',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_order_value' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'per_user_limit' => 'integer',
        'applicable_ids' => 'array',
        'is_active' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function redemptions()
    {
        return $this->hasMany(CouponRedemption::class, 'coupon_id');
    }
}
