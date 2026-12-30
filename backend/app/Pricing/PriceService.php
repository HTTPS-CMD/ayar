<?php

namespace App\Pricing;

use App\Events\PricesUpdated;
use App\Growth\PriceAlertChecker;
use App\Models\Instrument;
use App\Models\PriceOverride;
use App\Models\PriceSource;
use App\Models\PricingSetting;
use App\Pricing\Data\Candidate;
use App\Pricing\Data\Quote;
use App\Pricing\Data\RawQuote;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The price pipeline: collect from due sources → resolve one value per symbol → PricingEngine →
 * store snapshot in Redis, ticks and candles in Postgres → broadcast changes over Reverb.
 */
class PriceService
{
    public const RAW_KEY = 'prices.raw';

    public const SNAPSHOT_KEY = 'prices.snapshot';

    public function __construct(
        private SourceRegistry $registry,
        private QuoteResolver $resolver,
        private PricingEngine $engine,
    ) {}

    /** Recompute prices once the current request is finished (after an admin edit). */
    public static function republishSoon(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        \Illuminate\Support\defer(fn () => app(self::class)->publish(), 'prices.republish')->always();
    }

    /** Fetch every enabled source whose interval has passed. Returns [source key => error|null]. */
    public function collect(bool $force = false): array
    {
        $raw = Cache::get(self::RAW_KEY, []);
        $report = [];

        foreach (PriceSource::where('is_enabled', true)->get() as $source) {
            if (! $force && ! $source->isDue()) {
                continue;
            }

            $source->last_fetched_at = now();
            try {
                $quotes = $this->registry->make($source->key)->fetch(new SourceHttp($source->via_relay));
                foreach ($quotes as $q) {
                    $raw["{$q->symbol}|{$q->source}"] = $q->toArray();
                }
                $source->forceFill(['last_success_at' => now(), 'last_error' => null, 'failures' => 0]);
                $report[$source->key] = null;
            } catch (Throwable $e) {
                $source->forceFill(['last_error' => mb_substr($e->getMessage(), 0, 500), 'failures' => $source->failures + 1]);
                $report[$source->key] = $e->getMessage();
                Log::warning("Price source {$source->key} failed: {$e->getMessage()}");
            }
            $source->save();
        }

        Cache::forever(self::RAW_KEY, $raw);

        return $report;
    }

    /** @return array<string, Quote> */
    public function computeQuotes(?CarbonImmutable $now = null): array
    {
        $sources = PriceSource::where('is_enabled', true)->get()->keyBy('key');
        $candidates = [];
        foreach (Cache::get(self::RAW_KEY, []) as $item) {
            $q = RawQuote::fromArray($item);
            if ($src = $sources->get($q->source)) {
                $candidates[$q->symbol][] = new Candidate($q, $src->priority, $src->stale_after_seconds);
            }
        }

        $settings = PricingSetting::map();
        $inputs = $this->resolver->resolve($candidates, $settings['source.max_deviation'] ?? 0.03, $now);
        foreach ($inputs as $in) {
            if ($in->rejected !== []) {
                Log::notice("Outlier price dropped for {$in->symbol}: ".implode(', ', $in->rejected));
            }
        }

        $overrides = PriceOverride::active()->with('instrument:id,slug')->latest('id')->get()
            ->unique('instrument_id')
            ->mapWithKeys(fn (PriceOverride $o) => [$o->instrument->slug => $o->price])
            ->all();

        return $this->engine->compute($inputs, $settings, $overrides);
    }

    /** Compute, store and broadcast. Returns the slugs whose price changed. */
    public function publish(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $quotes = $this->computeQuotes($now);
        $instruments = Instrument::all()->keyBy('slug');
        $previous = Cache::get(self::SNAPSHOT_KEY)['quotes'] ?? [];

        $changed = [];
        foreach ($quotes as $slug => $q) {
            $instrument = $instruments->get($slug);
            if (! $instrument) {
                continue;
            }
            $prev = $previous[$slug] ?? null;
            $moved = ! $prev || (float) $prev['price'] !== $q->price;
            if ($moved) {
                $changed[] = $slug;
                DB::table('price_ticks')->insert([
                    'instrument_id' => $instrument->id, 'origin' => $q->origin, 'price' => $q->price, 'at' => $now,
                ]);
                $this->touchCandle($instrument->id, '1h', $now->startOfHour(), $q->price);
                $this->touchCandle($instrument->id, '1d', $now->startOfDay(), $q->price);
            }
        }

        $snapshot = [
            'updated_at' => $now->toIso8601String(),
            'quotes' => array_map(fn (Quote $q) => [
                'price' => $q->price,
                'origin' => $q->origin,
                'at' => $q->at->toIso8601String(),
                'stale' => $q->stale,
                'bubble' => $q->bubble,
            ], $quotes),
        ];
        Cache::forever(self::SNAPSHOT_KEY, $snapshot);

        if ($changed !== []) {
            try {
                app(PriceAlertChecker::class)->check(array_intersect_key($snapshot['quotes'], array_flip($changed)));
            } catch (Throwable $e) {
                Log::error('Price alert check failed: '.$e->getMessage());
            }
            try {
                broadcast(new PricesUpdated($snapshot['updated_at'], app(QuotePresenter::class)->present($snapshot, $changed)));
            } catch (Throwable $e) {
                Log::warning('Price broadcast failed: '.$e->getMessage());
            }
        }

        return $changed;
    }

    public function touchCandle(int $instrumentId, string $interval, CarbonImmutable $startsAt, float $price): void
    {
        DB::statement(
            'insert into candles (instrument_id, interval, starts_at, open, high, low, close) values (?, ?, ?, ?, ?, ?, ?)
             on conflict (instrument_id, interval, starts_at) do update set
               high = greatest(candles.high, excluded.high),
               low = least(candles.low, excluded.low),
               close = excluded.close',
            [$instrumentId, $interval, $startsAt, $price, $price, $price, $price],
        );
    }
}
