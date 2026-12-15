<?php

namespace App\Pricing;

use App\Models\Candle;
use App\Models\Instrument;
use Illuminate\Support\Facades\Cache;

/** Turns the stored snapshot into the public JSON shape, with change vs. yesterday's close. */
class QuotePresenter
{
    /**
     * @param  list<string>|null  $only  limit to these slugs
     * @return array<string, array>
     */
    public function present(array $snapshot, ?array $only = null): array
    {
        $instruments = Cache::remember('instruments.public', 60, fn () => Instrument::where('is_visible', true)->orderBy('sort')->get());
        $closes = $this->previousCloses();
        $out = [];

        foreach ($instruments as $i) {
            $q = $snapshot['quotes'][$i->slug] ?? null;
            if (! $q || ($only !== null && ! in_array($i->slug, $only, true))) {
                continue;
            }
            $prevClose = $closes[$i->id] ?? null;
            $out[$i->slug] = [
                'slug' => $i->slug,
                'name' => $i->name_fa,
                'tag' => $i->tag_fa,
                'group' => $i->group,
                'unit' => $i->unit,
                'decimals' => $i->decimals,
                'in_ticker' => $i->in_ticker,
                'price' => round($q['price'], $i->decimals),
                'change' => $prevClose ? round($q['price'] - $prevClose, $i->decimals) : null,
                'change_pct' => $prevClose ? round(($q['price'] / $prevClose - 1) * 100, 2) : null,
                'bubble_pct' => $q['bubble'] !== null ? round($q['bubble'] * 100, 2) : null,
                'origin' => match (true) {
                    $q['origin'] === 'override' => 'manual',
                    $q['origin'] === 'formula' => 'formula',
                    default => 'source',
                },
                'at' => $q['at'],
                'stale' => $q['stale'],
            ];
        }

        return $out;
    }

    /** instrument id => close of the last daily candle before today (Tehran). Cached for the day. */
    public function previousCloses(): array
    {
        $today = now()->startOfDay();

        return Cache::remember('prices.prev-close.'.$today->format('Y-m-d'), now()->endOfDay(), function () use ($today) {
            return Candle::query()
                ->where('interval', '1d')
                ->where('starts_at', '<', $today)
                ->where('starts_at', '>=', $today->copy()->subDays(10))
                ->orderBy('starts_at')
                ->get(['instrument_id', 'close'])
                ->pluck('close', 'instrument_id')
                ->all();
        });
    }
}
