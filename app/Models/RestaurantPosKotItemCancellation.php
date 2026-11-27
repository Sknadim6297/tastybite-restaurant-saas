<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantPosKotItemCancellation extends Model
{
    protected $fillable = [
        'restaurant_id',
        'pos_kot_id',
        'pos_kot_item_id',
        'pos_order_item_id',
        'quantity',
        'reason',
        'kitchen_status_at_cancel',
        'after_preparation',
        'actor_id',
        'actor_type',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'after_preparation' => 'boolean',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function kotItem(): BelongsTo
    {
        return $this->belongsTo(RestaurantPosKotItem::class, 'pos_kot_item_id');
    }

    public function kot(): BelongsTo
    {
        return $this->belongsTo(RestaurantPosKot::class, 'pos_kot_id');
    }
}
