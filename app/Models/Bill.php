<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bill extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'bills';

    protected $fillable = [
        'id',
        'bill_number',
        'owner_id',
        'session_id',
        'booking_id',
        'order_id',
        'bill_type',
        'line_items',
        'food_subtotal',
        'services_subtotal',
        'room_charges',
        'partner_delivery_charges',
        'packaging_charges',
        'discount_amount',
        'discount_reason',
        'coupon_code',
        'service_charge_amount',
        'tax_breakup',
        'total_tax',
        'round_off',
        'grand_total',
        'advance_deducted',
        'interim_paid',
        'balance_due',
        'payment_status',
        'payment_method',
        'amount_received',
        'change_returned',
        'tip_amount',
        'paid_at',
        'received_by',
        'generated_by',
        'printed',
        'emailed',
        'email_sent_to',
        'notes',
    ];

    protected $casts = [
        'line_items' => 'array',
        'tax_breakup' => 'array',
        'food_subtotal' => 'decimal:2',
        'services_subtotal' => 'decimal:2',
        'room_charges' => 'decimal:2',
        'partner_delivery_charges' => 'decimal:2',
        'packaging_charges' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'service_charge_amount' => 'decimal:2',
        'total_tax' => 'decimal:2',
        'round_off' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'advance_deducted' => 'decimal:2',
        'interim_paid' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'amount_received' => 'decimal:2',
        'change_returned' => 'decimal:2',
        'tip_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'printed' => 'boolean',
        'emailed' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function session()
    {
        return $this->belongsTo(GuestSession::class, 'session_id');
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function payments()
    {
        return $this->hasMany(BillPayment::class, 'bill_id');
    }
}
