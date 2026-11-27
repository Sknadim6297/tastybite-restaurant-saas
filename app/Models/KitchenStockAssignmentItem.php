<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenStockAssignmentItem extends Model
{
    protected $fillable = [
        'restaurant_id',
        'assignment_id',
        'inventory_item_id',
        'unit_id',
        'quantity',
        'base_quantity',
        'available_quantity_snapshot',
        'stock_transfer_id',
        'reversal_stock_transfer_id',
        'line_no',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'base_quantity' => 'decimal:6',
            'available_quantity_snapshot' => 'decimal:6',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(KitchenStockAssignment::class, 'assignment_id');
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
