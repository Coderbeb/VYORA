<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class FloorLayout extends Model
{
    use HasUuids;

    protected $table = 'floor_layouts';

    protected $fillable = ['id', 'owner_id', 'name', 'layout_data', 'is_default'];

    protected $casts = [
        'layout_data' => 'array',
        'is_default' => 'boolean',
    ];
}
