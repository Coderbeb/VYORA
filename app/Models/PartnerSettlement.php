<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class PartnerSettlement extends Model
{
    use HasUuids;

    protected $table = 'partner_settlements';

    protected $fillable = [
        'id', 'partnership_id', 'hotel_id', 'restaurant_id',
        'period_start', 'period_end', 'total_orders', 'gross_amount',
        'commission_percentage', 'commission_amount', 'delivery_charges',
        'disputed_amount', 'net_payable', 'status', 'payment_reference',
        'settled_at', 'settled_by', 'notes',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_orders' => 'integer',
        'gross_amount' => 'decimal:2',
        'commission_percentage' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'delivery_charges' => 'decimal:2',
        'disputed_amount' => 'decimal:2',
        'net_payable' => 'decimal:2',
        'settled_at' => 'datetime',
    ];
}
