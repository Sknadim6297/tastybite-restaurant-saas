<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryLocation extends Model
{
    protected $fillable = ['restaurant_id', 'name', 'code', 'description', 'status', 'location_kind'];

    public function balances(): HasMany
    {
        return $this->hasMany(InventoryStockBalance::class, 'location_id');
    }

    public function isKitchen(): bool
    {
        return ($this->location_kind ?? 'store') === 'kitchen';
    }

    /**
     * Owner-facing label (Main Store / Kitchen). Does not change stored name.
     */
    public function displayName(): string
    {
        return $this->isKitchen() ? 'Kitchen' : 'Main Store';
    }
}
