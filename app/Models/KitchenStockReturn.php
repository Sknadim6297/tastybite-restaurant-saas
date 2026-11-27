<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenStockReturn extends Model
{
    protected $fillable = [
        'restaurant_id', 'kitchen_id', 'source_location_id', 'destination_location_id',
        'return_number', 'business_date', 'status', 'idempotency_key', 'reason', 'notes',
        'returned_by', 'received_by', 'confirmed_at', 'reversed_by', 'reversed_at',
        'reversal_reason', 'reversal_idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'confirmed_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function kitchen(): BelongsTo
    {
        return $this->belongsTo(RestaurantKitchen::class, 'kitchen_id');
    }

    public function sourceLocation(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'source_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitchenStockReturnItem::class, 'return_id')->orderBy('line_no');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(KitchenStockReturnHistory::class, 'return_id')->orderBy('occurred_at');
    }
}
