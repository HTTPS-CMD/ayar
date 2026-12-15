<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Candle;
use App\Models\Instrument;
use App\Models\PricingSetting;
use App\Pricing\PriceService;
use App\Pricing\QuotePresenter;
use App\Pricing\Sym;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class PriceController extends Controller
{
    public function __construct(private QuotePresenter $presenter) {}

    /** GET /api/v1/prices — every visible price, grouped, with a 30-day sparkline. */
    public function index(): JsonResponse
    {
        $snapshot = Cache::get(PriceService::SNAPSHOT_KEY);
        if (! $snapshot) {
            return response()->json(['message' => 'قیمت‌ها هنوز آماده نیستند.'], 503);
        }

        $quotes = $this->presenter->present($snapshot);
        $sparks = $this->sparklines();
        foreach ($quotes as $slug => &$q) {
            $q['spark'] = $sparks[$slug] ?? [];
        }

        return response()->json([
            'updated_at' => $snapshot['updated_at'],
            'groups' => collect(Instrument::GROUPS)->map(fn ($name, $key) => ['key' => $key, 'name' => $name])->values(),
            'quotes' => $quotes,
        ])->header('Cache-Control', 'public, max-age=5');
    }

    /** GET /api/v1/prices/{slug} */
    public function show(string $slug): JsonResponse
    {
        $snapshot = Cache::get(PriceService::SNAPSHOT_KEY) ?? ['quotes' => []];
        $quote = $this->presenter->present($snapshot, [$slug])[$slug] ?? abort(404);

        return response()->json($quote);
    }

    /** GET /api/v1/candles/{slug}?interval=1d|1h&range=1w|1m|3m|6m|1y|all */
    public function candles(Request $request, string $slug): JsonResponse
    {
        $data = $request->validate([
            'interval' => ['sometimes', Rule::in(['1h', '1d'])],
            'range' => ['sometimes', Rule::in(['1d', '1w', '1m', '3m', '6m', '1y', 'all'])],
        ]);
        $interval = $data['interval'] ?? '1d';
        $range = $data['range'] ?? '3m';
        $instrument = Instrument::where('slug', $slug)->where('is_visible', true)->firstOrFail();

        $rows = Cache::remember("candles.{$slug}.{$interval}.{$range}", 30, function () use ($instrument, $interval, $range) {
            $since = match ($range) {
                '1d' => now()->subDay(), '1w' => now()->subWeek(), '1m' => now()->subMonth(),
                '3m' => now()->subMonths(3), '6m' => now()->subMonths(6), '1y' => now()->subYear(), 'all' => null,
            };

            return Candle::where('instrument_id', $instrument->id)
                ->where('interval', $interval)
                ->when($since, fn ($q) => $q->where('starts_at', '>=', $since))
                ->orderBy('starts_at')
                ->limit(5000)
                ->get()
                ->map(fn (Candle $c) => [
                    't' => $c->starts_at->getTimestamp(),
                    'o' => $c->open, 'h' => $c->high, 'l' => $c->low, 'c' => $c->close,
                ])->all();
        });

        return response()->json([
            'slug' => $slug, 'name' => $instrument->name_fa, 'unit' => $instrument->unit,
            'decimals' => $instrument->decimals, 'interval' => $interval, 'range' => $range, 'candles' => $rows,
        ]);
    }

    /** GET /api/v1/calculator?slug=silver-999-9&grams=100 — value of metal at the live rate. */
    public function calculate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', Rule::exists('instruments', 'slug')->where('in_calculator', true)],
            'grams' => ['required', 'numeric', 'gt:0', 'max:1000000'],
        ]);

        $snapshot = Cache::get(PriceService::SNAPSHOT_KEY) ?? ['quotes' => []];
        $rate = $snapshot['quotes'][$data['slug']]['price'] ?? abort(503, 'قیمت در دسترس نیست.');
        $step = PricingSetting::where('key', 'round.calculator')->value('value') ?: 1000;
        $grams = (float) $data['grams'];
        $isGold = str_starts_with($data['slug'], 'gold');
        $ounceUsd = $snapshot['quotes'][$isGold ? 'xau-usd' : 'xag-usd']['price'] ?? null;
        $purity = (float) Instrument::where('slug', $data['slug'])->value('purity') ?: 1000;
        $ounces = $grams * $purity / 1000 / Sym::TROY_OUNCE_GRAMS;

        return response()->json([
            'slug' => $data['slug'],
            'grams' => $grams,
            'rate' => $rate,
            'value' => round($grams * $rate / $step) * $step,
            'fine_ounces' => round($ounces, 3),
            'global_usd' => $ounceUsd ? round($ounces * $ounceUsd, 2) : null,
            'at' => $snapshot['updated_at'] ?? null,
        ]);
    }

    /** Last 30 daily closes for every instrument (today's is live), cached for a minute. */
    private function sparklines(): array
    {
        return Cache::remember('prices.sparklines', 60, function () {
            $slugs = Instrument::pluck('slug', 'id');

            return Candle::where('interval', '1d')
                ->where('starts_at', '>=', now()->subDays(30)->startOfDay())
                ->orderBy('starts_at')
                ->get(['instrument_id', 'close'])
                ->groupBy('instrument_id')
                ->mapWithKeys(fn ($rows, $id) => [$slugs[$id] => $rows->pluck('close')->all()])
                ->all();
        });
    }
}
