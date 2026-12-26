<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class InAppNotification extends Model
{
    use HasUuids;

    protected $table = 'in_app_notifications';

    protected $fillable = [
        'id',
        'owner_id',
        'recipient_type',
        'recipient_id',
        'type',
        'title',
        'message',
        'data',
        'channel',
        'priority',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }
}
