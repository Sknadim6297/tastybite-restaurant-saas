<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenDailyConsumption extends Model
{
    protected $fillable = [
        'restaurant_id', 'kitchen_id', 'location_id', 'consumption_number', 'business_date',
        'status', 'idempotency_key', 'notes', 'created_by', 'confirmed_by', 'confirmed_at',
        'reversed_by', 'reversed_at', 'reversal_reason', 'reversal_idempotency_key',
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

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitchenDailyConsumptionItem::class, 'consumption_id')->orderBy('line_no');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(KitchenDailyConsumptionHistory::class, 'consumption_id')->orderBy('occurred_at');
    }
}
