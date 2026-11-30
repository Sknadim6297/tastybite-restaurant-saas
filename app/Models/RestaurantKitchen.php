<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantKitchen extends Model
{
    protected $fillable = [
        'restaurant_id',
        'name',
        'code',
        'description',
        'responsible_person',
        'inventory_location_id',
        'status',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'inventory_location_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(KitchenStockAssignment::class, 'kitchen_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->archived_at === null;
    }

    /**
     * Owner-facing label. Every restaurant has one operational Kitchen.
     */
    public function displayName(): string
    {
        return 'Kitchen';
    }
}
