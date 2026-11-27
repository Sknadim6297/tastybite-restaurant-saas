<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenDailyConsumptionItem extends Model
{
    protected $fillable = [
        'restaurant_id', 'consumption_id', 'inventory_item_id', 'unit_id', 'batch_id',
        'quantity', 'base_quantity', 'available_quantity_snapshot', 'unit_cost', 'line_cost',
        'movement_id', 'line_no', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'base_quantity' => 'decimal:6',
            'available_quantity_snapshot' => 'decimal:6',
            'unit_cost' => 'decimal:6',
            'line_cost' => 'decimal:6',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(InventoryUnit::class, 'unit_id');
    }
}
