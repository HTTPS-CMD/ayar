<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use Audited;

    public const METALS = ['silver' => 'نقره', 'gold' => 'طلا'];

    public const MAKES = ['cast' => 'ریختگی', 'minted' => 'ضربی', 'shot' => 'ساچمه'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'weight_grams' => 'float',
            'purity' => 'float',
            'wage_pct' => 'float',
            'fixed_fee' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'is_sample' => 'boolean',
            'specs' => 'array',
            'images' => 'array',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /**
     * The instrument whose per-gram price this product is built on:
     * silver of the same purity, gold 24 for 995+ gold, gold 18 for 750.
     */
    public function baseSlug(): string
    {
        if ($this->metal === 'gold') {
            return $this->purity >= 995 ? 'gold-24' : 'gold-18';
        }

        return match (true) {
            $this->purity >= 999.9 => 'silver-999-9',
            $this->purity >= 995 => 'silver-995',
            $this->purity >= 990 => 'silver-990',
            default => 'silver-925',
        };
    }

    public function referenceSlug(): string
    {
        return $this->metal === 'gold' ? 'gold-24' : 'silver-999-9';
    }

    /** "۱۰۰ گرم", "۱ کیلو", "۱ اونس" */
    public function weightLabel(): string
    {
        $w = $this->weight_grams;
        $fa = fn ($n) => strtr((string) $n, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹', '.' => '٫']);
        if (abs($w - 31.1035) < 0.01) {
            return '۱ اونس';
        }
        if (fmod($w, 31.1035) < 0.01 && $w > 31) {
            return $fa(round($w / 31.1035)).' اونس';
        }
        if ($w >= 1000 && fmod($w, 1000) == 0) {
            return $fa($w / 1000).' کیلو';
        }

        return $fa(rtrim(rtrim(number_format($w, 3, '.', ''), '0'), '.')).' گرم';
    }
}
