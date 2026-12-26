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
        'menu_id',
        'item_code',
        'long_description',
        'photos',
        'sort_order',
        'compare_price',
        'tax_included',
        'tax_category',
        'pricing_variants',
        'food_type',
        'is_jain',
        'is_halal',
        'is_gluten_free',
        'allergens',
        'calories',
        'nutritional_info',
        'kitchen_station',
        'is_pre_made',
        'spice_levels_available',
        'available_quantity',
        'available_days',
        'available_from',
        'available_until',
        'tags',
        'is_service',
        'service_type',
        'requires_scheduling',
        'service_duration_minutes',
        'service_location',
        'total_orders',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_price' => 'decimal:2',
        'preparation_time' => 'integer',
        'sort_order' => 'integer',
        'is_veg' => 'boolean',
        'is_available' => 'boolean',
        'tax_included' => 'boolean',
        'is_jain' => 'boolean',
        'is_halal' => 'boolean',
        'is_gluten_free' => 'boolean',
        'is_pre_made' => 'boolean',
        'is_service' => 'boolean',
        'requires_scheduling' => 'boolean',
        'calories' => 'integer',
        'available_quantity' => 'integer',
        'service_duration_minutes' => 'integer',
        'total_orders' => 'integer',
        'modifiers' => 'array',
        'photos' => 'array',
        'pricing_variants' => 'array',
        'allergens' => 'array',
        'nutritional_info' => 'array',
        'spice_levels_available' => 'array',
        'available_days' => 'array',
        'tags' => 'array',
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
