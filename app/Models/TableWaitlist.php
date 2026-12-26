<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class TableWaitlist extends Model
{
    use HasUuids;

    protected $table = 'table_waitlist';

    protected $fillable = [
        'id', 'owner_id', 'guest_name', 'guest_phone', 'party_size',
        'estimated_wait_minutes', 'status', 'notes',
    ];

    protected $casts = [
        'party_size' => 'integer',
        'estimated_wait_minutes' => 'integer',
    ];
}
