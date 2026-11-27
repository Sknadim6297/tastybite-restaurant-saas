<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenWastageRecord extends Model
{
    protected $fillable = [
        'restaurant_id', 'kitchen_id', 'location_id', 'inventory_item_id', 'unit_id',
        'batch_id', 'movement_id', 'wastage_number', 'business_date', 'quantity',
        'base_quantity', 'cost', 'reason', 'idempotency_key', 'recorded_by', 'wasted_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'quantity' => 'decimal:6',
            'base_quantity' => 'decimal:6',
            'cost' => 'decimal:6',
            'wasted_at' => 'datetime',
        ];
    }

    public function kitchen(): BelongsTo
    {
        return $this->belongsTo(RestaurantKitchen::class, 'kitchen_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(InventoryUnit::class, 'unit_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }
}
