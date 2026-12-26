<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class GuestSession extends Model
{
    use HasUuids;

    protected $table = 'guest_sessions';

    protected $fillable = [
        'id',
        'session_code',
        'owner_id',
        'property_type',
        'session_type',
        'location_type',
        'location_id',
        'location_label',
        'status',
        'guest_name',
        'guest_phone',
        'guest_count',
        'booking_id',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'delivery_charge',
        'service_charge',
        'grand_total',
        'payment_status',
        'payment_method',
        'amount_received',
        'change_returned',
        'tip_amount',
        'device_info',
        'ip_address',
        'notes',
        'flags',
        'opened_at',
        'bill_requested_at',
        'closed_at',
        'closed_by',
        'last_activity_at',
        'auto_expire_at',
    ];

    protected $casts = [
        'guest_count' => 'integer',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'service_charge' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'amount_received' => 'decimal:2',
        'change_returned' => 'decimal:2',
        'tip_amount' => 'decimal:2',
        'flags' => 'array',
        'opened_at' => 'datetime',
        'bill_requested_at' => 'datetime',
        'closed_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'auto_expire_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function bills()
    {
        return $this->hasMany(Bill::class, 'session_id');
    }
}
