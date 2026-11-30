<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenStockAssignment extends Model
{
    protected $fillable = [
        'restaurant_id',
        'kitchen_id',
        'source_location_id',
        'destination_location_id',
        'assignment_number',
        'slip_number',
        'business_date',
        'status',
        'idempotency_key',
        'notes',
        'received_by',
        'created_by',
        'confirmed_by',
        'confirmed_at',
        'reversed_by',
        'reversed_at',
        'reversal_reason',
        'reversal_idempotency_key',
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
        return $this->hasMany(KitchenStockAssignmentItem::class, 'assignment_id')->orderBy('line_no');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(KitchenStockAssignmentHistory::class, 'assignment_id')->orderBy('occurred_at');
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isReversed(): bool
    {
        return $this->status === 'reversed';
    }
}
