<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class StaffMember extends Model
{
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
