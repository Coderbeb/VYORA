<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TableServiceRequest extends Model
{
    protected $table = 'table_service_requests';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'owner_id',
        'table_number',
        'type',
        'status',
        'handled_by_staff_id',
        'completed_at',
    ];

    protected $casts = [
        'table_number' => 'integer',
        'completed_at' => 'datetime',
    ];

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
