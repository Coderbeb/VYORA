<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class BillPayment extends Model
{
    use HasUuids;

    protected $table = 'bill_payments';

    protected $fillable = [
        'id',
        'bill_id',
        'owner_id',
        'amount',
        'payment_method',
        'reference',
        'is_interim',
        'received_by',
        'notes',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_interim' => 'boolean',
        'paid_at' => 'datetime',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class, 'bill_id');
    }
}
