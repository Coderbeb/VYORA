<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class MenuItem extends Model
{
    use HasUuids, SoftDeletes;

    protected static function booted(): void
    {
        $invalidate = static function (self $item): void {
            if ($item->owner_id) {
                Cache::forget("takeaway_menu_v1_{$item->owner_id}");
            }
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected $table = 'menu_items';

    protected $fillable = [
        'id',
        'owner_id',
        'category_id',
        'name',
        'description',
        'price',
        'image_url',
        'preparation_time',
        'is_veg',
        'is_available',
        'modifiers',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'preparation_time' => 'integer',
        'is_veg' => 'boolean',
        'is_available' => 'boolean',
        'modifiers' => 'array',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function category()
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'menu_item_id');
    }
}
