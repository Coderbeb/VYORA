<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class MenuCategory extends Model
{
    use HasUuids, SoftDeletes;

    protected static function booted(): void
    {
        $invalidate = static function (self $category): void {
            if ($category->owner_id) {
                Cache::forget("takeaway_menu_v1_{$category->owner_id}");
            }
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected $table = 'menu_categories';

    protected $fillable = [
        'id',
        'owner_id',
        'name',
        'description',
        'sort_order',
        'tax_rate',
        'parent_id',
        'image_url',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'tax_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function items()
    {
        return $this->hasMany(MenuItem::class, 'category_id')->orderBy('created_at', 'desc');
    }

    public function menuItems()
    {
        return $this->items();
    }
}
