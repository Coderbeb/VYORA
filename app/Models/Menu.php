<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'menus';

    protected $fillable = [
        'id', 'owner_id', 'name', 'menu_type', 'available_days',
        'available_from', 'available_until', 'seasonal_from', 'seasonal_until',
        'is_active', 'sort_order',
    ];

    protected $casts = [
        'available_days' => 'array',
        'seasonal_from' => 'date',
        'seasonal_until' => 'date',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function items()
    {
        return $this->hasMany(MenuItem::class, 'menu_id');
    }
}
