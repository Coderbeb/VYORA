<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ComboItem extends Model
{
    use HasUuids;

    protected $table = 'combo_items';

    protected $fillable = ['id', 'combo_id', 'menu_item_id', 'quantity'];

    protected $casts = ['quantity' => 'integer'];

    public function combo()
    {
        return $this->belongsTo(Combo::class, 'combo_id');
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }
}
