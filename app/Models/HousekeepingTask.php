<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class HousekeepingTask extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'housekeeping_tasks';

    protected $fillable = [
        'id', 'owner_id', 'room_id', 'booking_id', 'task_type', 'priority',
        'status', 'assigned_to', 'assigned_at', 'started_at', 'completed_at',
        'verified_by', 'verified_at', 'checklist', 'issues_found', 'notes',
        'photos_before', 'photos_after',
    ];

    protected $casts = [
        'checklist' => 'array',
        'photos_before' => 'array',
        'photos_after' => 'array',
        'assigned_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}
