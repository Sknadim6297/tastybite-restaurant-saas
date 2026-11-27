<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenDailyClosing extends Model
{
    protected $fillable = [
        'restaurant_id', 'kitchen_id', 'location_id', 'closing_number', 'business_date',
        'status', 'idempotency_key', 'notes', 'created_by', 'confirmed_by', 'confirmed_at',
        'reopened_by', 'reopened_at', 'reopen_reason',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'confirmed_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function kitchen(): BelongsTo
    {
        return $this->belongsTo(RestaurantKitchen::class, 'kitchen_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitchenDailyClosingItem::class, 'closing_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(KitchenDailyClosingHistory::class, 'closing_id')->orderBy('occurred_at');
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }
}
