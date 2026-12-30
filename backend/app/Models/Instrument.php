<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Instrument extends Model
{
    public const GROUPS = [
        'silver' => 'نقره ایران',
        'gold' => 'طلا',
        'coin' => 'سکه',
        'global' => 'جهانی',
        'havaleh' => 'حواله',
        'shot' => 'ساچمه و خام',
        'fx' => 'ارز',
        'crypto' => 'رمزارز',
    ];

    public const UNITS = ['irt' => 'تومان', 'usd' => 'دلار', 'ratio' => 'نسبت'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'purity' => 'float',
            'is_visible' => 'boolean',
            'in_ticker' => 'boolean',
            'in_calculator' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('instruments.public'));
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(PriceOverride::class);
    }

    public function candles(): HasMany
    {
        return $this->hasMany(Candle::class);
    }
}
