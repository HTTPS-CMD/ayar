<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceOverride extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price' => 'float', 'expires_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $override) {
            $override->created_by ??= auth()->id();
        });
        static::saved(fn () => \App\Pricing\PriceService::republishSoon());
        static::deleted(fn () => \App\Pricing\PriceService::republishSoon());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
