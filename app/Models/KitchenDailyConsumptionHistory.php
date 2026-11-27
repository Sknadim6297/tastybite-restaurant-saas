<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KitchenDailyConsumptionHistory extends Model
{
    protected $fillable = [
        'restaurant_id', 'consumption_id', 'actor_id', 'actor_type', 'event',
        'from_status', 'to_status', 'details', 'occurred_at',
    ];

    protected function casts(): array
    {
        return ['details' => 'array', 'occurred_at' => 'datetime'];
    }
}
