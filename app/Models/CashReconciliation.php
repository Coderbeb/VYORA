<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class CashReconciliation extends Model
{
    use HasUuids;

    protected $table = 'cash_reconciliations';

    protected $fillable = [
        'id',
        'owner_id',
        'business_date',
        'opening_float',
        'expected_cash',
        'counted_cash',
        'variance',
        'total_online',
        'total_tips',
        'total_discounts',
        'bills_count',
        'closed_by',
        'notes',
        'status',
    ];

    protected $casts = [
        'business_date' => 'date',
        'opening_float' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'counted_cash' => 'decimal:2',
        'variance' => 'decimal:2',
        'total_online' => 'decimal:2',
        'total_tips' => 'decimal:2',
        'total_discounts' => 'decimal:2',
        'bills_count' => 'integer',
    ];
}
