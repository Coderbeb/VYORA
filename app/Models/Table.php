<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class Table extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'tables';

    protected $fillable = [
        'id',
        'owner_id',
        'table_number',
        'qr_code_data',
        'qr_code_image_url',
        'session_version',
        'is_active',
    ];

    protected $casts = [
        'table_number' => 'integer',
        'session_version' => 'integer',
        'is_active' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }
}
