<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class PropertyArea extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'property_areas';

    protected $fillable = [
        'id',
        'owner_id',
        'name',
        'area_code',
        'area_type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function qrCode()
    {
        return $this->hasOne(QrCode::class, 'linked_entity_id')->where('type', 'area');
    }
}
