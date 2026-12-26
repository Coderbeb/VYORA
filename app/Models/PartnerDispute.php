<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class PartnerDispute extends Model
{
    use HasUuids;

    protected $table = 'partner_disputes';

    protected $fillable = [
        'id', 'partnership_id', 'order_id', 'raised_by_owner_id',
        'reason', 'evidence_notes', 'disputed_amount', 'status',
        'resolution_notes', 'resolved_by', 'resolved_at',
    ];

    protected $casts = [
        'disputed_amount' => 'decimal:2',
        'resolved_at' => 'datetime',
    ];
}
