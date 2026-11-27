<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantPosKotItem extends Model
{
    protected $fillable = [
        'restaurant_id',
        'pos_kot_id',
        'pos_order_item_id',
        'menu_item_id',
        'item_name',
        'quantity',
        'cancelled_quantity',
        'special_instructions',
        'line_status',
    ];

    public function kot(): BelongsTo
    {
        return $this->belongsTo(RestaurantPosKot::class, 'pos_kot_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(RestaurantPosOrderItem::class, 'pos_order_item_id');
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(RestaurantPosKotItemCancellation::class, 'pos_kot_item_id');
    }

    public function activeQuantity(): int
    {
        return max(0, (int) $this->quantity - (int) $this->cancelled_quantity);
    }
}
