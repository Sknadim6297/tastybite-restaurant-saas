<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenDailyClosingItem extends Model
{
    protected $fillable = [
        'restaurant_id', 'closing_id', 'inventory_item_id', 'opening_quantity', 'assigned_quantity',
        'other_in_quantity', 'consumed_quantity', 'wastage_quantity', 'returned_quantity',
        'other_out_quantity', 'adjustment_quantity', 'expected_closing_quantity',
        'actual_closing_quantity', 'variance_quantity', 'unit_cost', 'closing_value',
        'variance_reason', 'adjustment_id',
    ];

    protected function casts(): array
    {
        return [
            'opening_quantity' => 'decimal:6',
            'assigned_quantity' => 'decimal:6',
            'other_in_quantity' => 'decimal:6',
            'consumed_quantity' => 'decimal:6',
            'wastage_quantity' => 'decimal:6',
            'returned_quantity' => 'decimal:6',
            'other_out_quantity' => 'decimal:6',
            'adjustment_quantity' => 'decimal:6',
            'expected_closing_quantity' => 'decimal:6',
            'actual_closing_quantity' => 'decimal:6',
            'variance_quantity' => 'decimal:6',
            'unit_cost' => 'decimal:6',
            'closing_value' => 'decimal:6',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
