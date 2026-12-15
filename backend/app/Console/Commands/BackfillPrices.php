<?php

namespace App\Console\Commands;

use App\Models\Instrument;
use App\Models\PricingSetting;
use App\Pricing\Adapters\PriceDbAdapter;
use App\Pricing\Data\ResolvedInput;
use App\Pricing\PriceService;
use App\Pricing\PricingEngine;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Builds daily candles for every instrument from PriceDB's daily history (available since Azar 1402),
 * running each day through the same PricingEngine with today's coefficients. High and low are
 * approximations: the engine is run once on every input's daily high and once on its low.
 */
class BackfillPrices extends Command
{
    protected $signature = 'prices:backfill {--from=2023-11-28 : First day (Gregorian)} {--overwrite : Replace existing daily candles}';

    protected $description = 'Fill daily candles from PriceDB history so the charts have data from day one';

    public function handle(PricingEngine $engine): int
    {
        $from = $this->option('from');
        $series = [];
        foreach (PriceDbAdapter::MAP as $path => [$symbol, $div]) {
            $this->line("Fetching {$path} …");
            $res = Http::timeout(30)->retry(2, 1000)->get("https://api.priceto.day/v1/history/{$path}", ['from' => $from]);
            foreach ($res->json('result') ?? [] as $row) {
                $day = substr($row['time'], 0, 10);
                $series[$day][$symbol] = [$row['price'] / $div, ($row['high'] ?? $row['price']) / $div, ($row['low'] ?? $row['price']) / $div];
            }
        }
        ksort($series);

        $settings = PricingSetting::map();
        $ids = Instrument::pluck('id', 'slug');
        $last = [];
        $prevClose = [];
        $rows = 0;

        DB::transaction(function () use ($series, $settings, $ids, $engine, &$last, &$prevClose, &$rows) {
            foreach ($series as $day => $values) {
                $last = array_replace($last, $values);   // carry forward symbols missing on this day (Fridays)
                $startsAt = CarbonImmutable::parse($day, config('app.timezone'))->startOfDay();
                $at = $startsAt->setTime(12, 0);

                $runs = [];
                foreach ([0, 1, 2] as $k) {   // 0 close, 1 high, 2 low
                    $inputs = [];
                    foreach ($last as $symbol => $v) {
                        $inputs[$symbol] = new ResolvedInput($symbol, $v[$k], 'pricedb', $at);
                    }
                    $runs[$k] = $engine->compute($inputs, $settings);
                }

                foreach ($runs[0] as $slug => $q) {
                    if (! isset($ids[$slug])) {
                        continue;
                    }
                    $prices = array_filter([$q->price, $runs[1][$slug]->price ?? null, $runs[2][$slug]->price ?? null]);
                    $open = $prevClose[$slug] ?? $q->price;
                    $conflict = $this->option('overwrite')
                        ? 'do update set open = excluded.open, high = excluded.high, low = excluded.low, close = excluded.close'
                        : 'do nothing';
                    DB::statement(
                        "insert into candles (instrument_id, interval, starts_at, open, high, low, close) values (?, '1d', ?, ?, ?, ?, ?)
                         on conflict (instrument_id, interval, starts_at) {$conflict}",
                        [$ids[$slug], $startsAt, $open, max([...$prices, $open]), min([...$prices, $open]), $q->price],
                    );
                    $prevClose[$slug] = $q->price;
                    $rows++;
                }
            }
        });

        Cache::forget('prices.prev-close.'.now()->format('Y-m-d'));
        $this->info(count($series)." days, {$rows} daily candles written.");

        return self::SUCCESS;
    }
}
