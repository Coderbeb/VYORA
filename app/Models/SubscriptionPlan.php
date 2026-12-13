<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class SubscriptionPlan extends Model
{
    use HasUuids;

    protected $table = 'subscription_plans';

    protected $fillable = [
        'id',
        'tier', // FREE, PRO, PREMIUM
        'business_type', // RESTAURANT, HOTEL, COMBO
        'price',
        'half_yearly_price',
        'allow_monthly',
        'allow_half_yearly',
        'max_tables',
        'max_rooms',
        'features',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'half_yearly_price' => 'decimal:2',
        'allow_monthly' => 'boolean',
        'allow_half_yearly' => 'boolean',
        'max_tables' => 'integer',
        'max_rooms' => 'integer',
        'features' => 'array',
    ];

    /**
     * Resolve the exact 6-month half-yearly total configured for this plan,
     * falling back to the legacy 15% multi-month discount when unset.
     */
    public function getHalfYearlyTotal(): float
    {
        if ($this->half_yearly_price !== null) {
            return round((float) $this->half_yearly_price, 2);
        }
        return round((float) $this->price * 6 * 0.85, 2);
    }

    public function owners()
    {
        return $this->hasMany(Owner::class, 'plan_id');
    }
}
