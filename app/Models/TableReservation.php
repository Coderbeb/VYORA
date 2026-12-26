<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class TableReservation extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'table_reservations';

    protected $fillable = [
        'id', 'owner_id', 'guest_name', 'guest_phone', 'guest_email',
        'party_size', 'reservation_date', 'time_slot', 'duration_minutes',
        'table_preference', 'table_id', 'status', 'occasion',
        'special_requests', 'source', 'notes',
    ];

    protected $casts = [
        'party_size' => 'integer',
        'duration_minutes' => 'integer',
        'reservation_date' => 'date',
    ];

    public function table()
    {
        return $this->belongsTo(Table::class, 'table_id');
    }
}
