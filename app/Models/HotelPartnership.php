<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class HotelPartnership extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'hotel_partnerships';

    protected $fillable = [
        'id', 'hotel_id', 'restaurant_id', 'status', 'billing_mode',
        'commission_percentage', 'delivery_arrangement', 'delivery_charge_amount',
        'delivery_charge_bearer', 'min_order_value', 'max_delivery_time_minutes',
        'operating_hours', 'special_pricing', 'share_type', 'shared_menu_items',
        'hotel_curated_items', 'settlement_frequency', 'initiated_by',
        'request_message', 'rejected_reason', 'rejected_at', 'counter_terms',
        'accepted_at', 'paused_at', 'paused_reason', 'terminated_at',
        'terminated_reason', 'terminated_by',
    ];

    protected $casts = [
        'commission_percentage' => 'decimal:2',
        'delivery_charge_amount' => 'decimal:2',
        'min_order_value' => 'decimal:2',
        'max_delivery_time_minutes' => 'integer',
        'operating_hours' => 'array',
        'special_pricing' => 'boolean',
        'shared_menu_items' => 'array',
        'hotel_curated_items' => 'array',
        'counter_terms' => 'array',
        'rejected_at' => 'datetime',
        'accepted_at' => 'datetime',
        'paused_at' => 'datetime',
        'terminated_at' => 'datetime',
    ];

    public function hotel()
    {
        return $this->belongsTo(Owner::class, 'hotel_id');
    }

    public function restaurant()
    {
        return $this->belongsTo(Owner::class, 'restaurant_id');
    }

    public function settlements()
    {
        return $this->hasMany(PartnerSettlement::class, 'partnership_id');
    }

    public function disputes()
    {
        return $this->hasMany(PartnerDispute::class, 'partnership_id');
    }
}
