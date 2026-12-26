<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class StaffMember extends Model
{
    use SoftDeletes;
    protected $table = 'staff_members';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'owner_id',
        'name',
        'username',
        'email',
        'phone',
        'password_hash',
        'pin',
        'role',
        'is_active',
        'department',
        'profile_photo',
        'emergency_contact',
        'assigned_areas',
        'shift_schedule',
        'permissions_override',
        'joined_date',
        'last_login',
        'created_by',
        'token_version',
    ];

    protected $hidden = [
        'password_hash',
        'pin',
    ];

    protected $appends = [
        'has_pin',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'assigned_areas' => 'array',
        'shift_schedule' => 'array',
        'permissions_override' => 'array',
        'joined_date' => 'date',
        'last_login' => 'datetime',
        'token_version' => 'integer',
    ];

    public function getHasPinAttribute(): bool
    {
        return !empty($this->pin);
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }
}
