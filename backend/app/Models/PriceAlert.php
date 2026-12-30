<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceAlert extends Model
{
    public const MAX_ACTIVE_PER_USER = 10;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'target_price' => 'float', 'price_at_creation' => 'float', 'triggered_price' => 'float',
            'is_active' => 'boolean', 'triggered_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }
}
