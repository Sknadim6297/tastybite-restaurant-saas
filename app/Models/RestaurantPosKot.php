<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantPosKot extends Model
{
    protected $fillable = [
        'restaurant_id', 'pos_order_id', 'kot_sequence', 'kot_type', 'submission_idempotency_key',
        'kot_number', 'restaurant_name', 'order_number', 'items', 'order_type', 'table_number',
        'kitchen_status', 'accepted_at', 'preparing_at', 'ready_at', 'served_at', 'dispatched_at',
        'cancelled_at', 'reprint_count', 'printed_at', 'last_printed_at',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'accepted_at' => 'immutable_datetime',
            'preparing_at' => 'immutable_datetime',
            'ready_at' => 'immutable_datetime',
            'served_at' => 'immutable_datetime',
            'dispatched_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'printed_at' => 'immutable_datetime',
            'last_printed_at' => 'immutable_datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RestaurantPosOrder::class, 'pos_order_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function kotItems(): HasMany
    {
        return $this->hasMany(RestaurantPosKotItem::class, 'pos_kot_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(RestaurantPosKotStatusHistory::class, 'pos_kot_id')->orderBy('changed_at');
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(RestaurantPosKotItemCancellation::class, 'pos_kot_id');
    }
}
