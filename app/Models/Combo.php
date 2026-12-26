<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class Combo extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'combos';

    protected $fillable = [
        'id', 'owner_id', 'name', 'description', 'image_url',
        'combo_price', 'original_price', 'available_days',
        'available_from', 'available_until', 'is_active',
    ];

    protected $casts = [
        'combo_price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'available_days' => 'array',
        'is_active' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function comboItems()
    {
        return $this->hasMany(ComboItem::class, 'combo_id');
    }
}
