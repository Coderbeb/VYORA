<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PushSubscription extends Model
{
    use HasUuids;

    protected $table = 'push_subscriptions';

    protected $fillable = [
        'id',
        'owner_id',
        'staff_id',
        'role',
        'endpoint',
        'endpoint_hash',
        'public_key',
        'auth_token',
        'content_encoding',
        'device_label',
        'user_agent',
        'notify_orders',
        'notify_services',
        'last_used_at',
    ];

    protected $hidden = [
        'public_key',
        'auth_token',
    ];

    protected $casts = [
        'notify_orders' => 'boolean',
        'notify_services' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function staffMember()
    {
        return $this->belongsTo(StaffMember::class, 'staff_id');
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', trim($endpoint));
    }
}
