<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class OrderItem extends Model
{
    use HasUuids;

    protected $table = 'order_items';

    protected $fillable = [
        'id',
        'order_id',
        'menu_item_id',
        'menu_item_name',
        'quantity',
        'price',
        'selected_variant',
        'selected_addons',
        'notes',
        'is_complimentary',
        'complimentary_reason',
        'discount_amount',
        'item_status',
        'kitchen_station',
        'spice_level',
        'cancelled_reason',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'decimal:2',
        'selected_addons' => 'array',
        'is_complimentary' => 'boolean',
        'discount_amount' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }
}
