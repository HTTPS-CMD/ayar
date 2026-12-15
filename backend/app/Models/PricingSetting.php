<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class PricingSetting extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Pricing\PriceService::republishSoon());
        static::deleted(fn () => \App\Pricing\PriceService::republishSoon());
    }

    protected function casts(): array
    {
        return ['value' => 'float'];
    }

    /** @return array<string, float> */
    public static function map(): array
    {
        return static::query()->pluck('value', 'key')->map(fn ($v) => (float) $v)->all();
    }
}
