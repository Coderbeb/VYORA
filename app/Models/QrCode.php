<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class QrCode extends Model
{
    use HasUuids;

    protected $table = 'qr_codes';

    protected $fillable = [
        'id',
        'owner_id',
        'type', // table, room, area
        'linked_entity_id',
        'short_code',
        'qr_url',
        'is_active',
        'style_config',
        'total_scans',
        'last_scanned_at',
        'regenerated_count',
        'version',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'style_config' => 'array',
        'total_scans' => 'integer',
        'last_scanned_at' => 'datetime',
        'regenerated_count' => 'integer',
        'version' => 'integer',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }
}
