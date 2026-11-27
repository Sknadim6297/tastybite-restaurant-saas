<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenStockAssignmentHistory extends Model
{
    protected $fillable = [
        'restaurant_id',
        'assignment_id',
        'actor_id',
        'actor_type',
        'event',
        'from_status',
        'to_status',
        'details',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(KitchenStockAssignment::class, 'assignment_id');
    }
}
