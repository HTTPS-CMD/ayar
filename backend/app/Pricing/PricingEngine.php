<?php

namespace App\Pricing;

use App\Pricing\Data\Quote;
use App\Pricing\Data\ResolvedInput;
use Carbon\CarbonImmutable;

/**
 * Builds every price on the site from the resolved raw inputs. The frontend never computes a price.
 *
 *   gram (toman)    = ounce × USDT / 31.1035
 *   silver purity   = gram × purity/1000 × (1 + b)          b = bubble.silver-999-9 (+ adj.<slug> for other purities)
 *   havaleh         = gram × (1 + bubble.silver-havaleh)
 *   shot / raw      = silver 999.9 × (1 + adj)
 *   buy price       = sell × (1 − spread)
 *   gold 18 (no source) = gold gram × 0.75 × (1 + bubble.gold-18)
 *
 * A manual price (override) wins over the formula. Prices built on it follow: when silver 999.9 is set by hand,
 * its effective bubble = manual ÷ (gram × 0.9999) − 1 is used for the other purities too.
 */
class PricingEngine
{
    /** Prices published straight from one input (instrument slug => [symbol, rounding kind or null]). */
    public const DIRECT = [
        'coin-bahar' => [Sym::COIN_BAHAR_IRT, 'gold'],
        'coin-nim' => [Sym::COIN_NIM_IRT, 'gold'],
        'coin-rob' => [Sym::COIN_ROB_IRT, 'gold'],
        'coin-gerami' => [Sym::COIN_GERAMI_IRT, 'gold'],
        'parsian-200' => [Sym::PARSIAN_200_IRT, null],
        'parsian-500' => [Sym::PARSIAN_500_IRT, null],
        'try' => [Sym::TRY_IRT, null],
        'cny' => [Sym::CNY_IRT, null],
        'btc' => [Sym::BTC_IRT, null],
        'eth' => [Sym::ETH_IRT, null],
    ];

    /** @var array<string, Quote> */
    private array $quotes = [];

    private array $settings = [];

    private array $overrides = [];

    /** @var array<string, ResolvedInput> */
    private array $inputs = [];

    /**
     * @param  array<string, ResolvedInput>  $inputs  raw symbol => resolved value
     * @param  array<string, float>  $settings  pricing_settings key => value
     * @param  array<string, float>  $overrides  instrument slug => manual price
     * @return array<string, Quote>
     */
    public function compute(array $inputs, array $settings, array $overrides = []): array
    {
        $this->quotes = [];
        $this->inputs = $inputs;
        $this->settings = $settings;
        $this->overrides = $overrides;

        // Raw prices published as they are.
        $xau = $this->fromInput('xau-usd', Sym::XAU_USD);
        $xag = $this->fromInput('xag-usd', Sym::XAG_USD);
        $usdt = $this->fromInput('usdt', Sym::USDT_IRT);
        $this->fromInput('usd', Sym::USD_IRT);
        $this->fromInput('euro', Sym::EUR_IRT);
        $this->fromInput('gbp', Sym::GBP_IRT);
        $this->fromInput('aed', Sym::AED_IRT);
        $this->fromInput('coin-emami', Sym::COIN_EMAMI_IRT, 'gold');
        foreach (self::DIRECT as $slug => [$symbol, $round]) {
            $this->fromInput($slug, $symbol, $round);
        }

        // Global.
        if ($xau && $xag) {
            $this->put('gold-silver-ratio', $xau->price / $xag->price, [$xau, $xag]);
        }
        if ($xag) {
            $this->put('silver-kilo-usd', $xag->price * Sym::OUNCES_PER_KILO, [$xag]);
        }
        $agGram = ($xag && $usdt) ? $this->put('silver-gram-global', $xag->price * $usdt->price / Sym::TROY_OUNCE_GRAMS, [$xag, $usdt]) : null;
        $auGram = ($xau && $usdt) ? $this->put('gold-gram-global', $xau->price * $usdt->price / Sym::TROY_OUNCE_GRAMS, [$xau, $usdt]) : null;

        // Silver (Iran).
        if ($agGram) {
            $b = $this->s('bubble.silver-999-9');
            $s9999 = $this->put('silver-999-9', $this->round($agGram->price * 0.9999 * (1 + $b), 'silver'), [$agGram]);
            $bEff = $s9999->price / ($agGram->price * 0.9999) - 1;
            $this->withBubble('silver-999-9', $bEff);

            foreach (['silver-995' => 995, 'silver-990' => 990, 'silver-925' => 925] as $slug => $purity) {
                $q = $this->put($slug, $this->round($agGram->price * $purity / 1000 * (1 + $bEff + $this->s("adj.{$slug}")), 'silver'), [$s9999]);
                $this->withBubble($slug, $q->price / ($agGram->price * $purity / 1000) - 1);
            }

            $this->put('silver-shot', $this->round($s9999->price * (1 + $this->s('adj.silver-shot')), 'silver'), [$s9999]);
            $this->put('silver-raw', $this->round($s9999->price * (1 + $this->s('adj.silver-raw')), 'silver'), [$s9999]);

            $s925 = $this->quotes['silver-925'];
            $this->put('silver-buy-925', $this->round($s925->price * (1 - $this->s('spread.silver-buy-925')), 'silver'), [$s925]);
            $this->put('silver-buy-scrap', $this->round($s925->price * (1 - $this->s('spread.silver-buy-scrap')), 'silver'), [$s925]);

            $hav = $this->put('silver-havaleh', $this->round($agGram->price * (1 + $this->s('bubble.silver-havaleh')), 'silver'), [$agGram]);
            $this->withBubble('silver-havaleh', $hav->price / $agGram->price - 1);
            $this->put('silver-havaleh-kilo', $hav->price * 1000, [$hav]);
        }

        // Gold (Iran): the Iranian source first, the formula as fallback.
        $g18 = $this->fromInput('gold-18', Sym::GOLD18_IRT, 'gold');
        if (! $g18 && $auGram) {
            $g18 = $this->put('gold-18', $this->round($auGram->price * 0.75 * (1 + $this->s('bubble.gold-18')), 'gold'), [$auGram]);
        }
        if ($g18) {
            if ($auGram) {
                $this->withBubble('gold-18', $g18->price / ($auGram->price * 0.75) - 1);
            }
            if (! $this->fromInput('gold-24', Sym::GOLD24_IRT, 'gold')) {
                $this->put('gold-24', $this->round($g18->price / 0.75, 'gold'), [$g18]);
            }
            if (! $this->fromInput('gold-mesghal', Sym::MESGHAL_IRT, 'gold')) {
                $this->put('gold-mesghal', $this->round($g18->price * Sym::MESGHAL_GRAMS * 705 / 750, 'gold'), [$g18]);
            }
        }

        return $this->quotes;
    }

    /** Publish a raw input as an instrument (or its override). Returns null when there is neither. */
    private function fromInput(string $slug, string $symbol, ?string $round = null): ?Quote
    {
        $in = $this->inputs[$symbol] ?? null;
        if (! $in && ! isset($this->overrides[$slug])) {
            return null;
        }
        if (! $in) {
            return $this->quotes[$slug] = new Quote($slug, (float) $this->overrides[$slug], 'override', CarbonImmutable::now());
        }

        $price = $round ? $this->round($in->price, $round) : $in->price;
        $q = new Quote($slug, $price, $in->source, $in->at, $in->stale);

        return $this->quotes[$slug] = $this->applyOverride($q);
    }

    /** @param list<Quote> $deps */
    private function put(string $slug, float $price, array $deps): Quote
    {
        $at = min(array_map(fn (Quote $d) => $d->at, $deps));
        $stale = array_reduce($deps, fn ($c, Quote $d) => $c || $d->stale, false);

        return $this->quotes[$slug] = $this->applyOverride(new Quote($slug, $price, 'formula', $at, $stale));
    }

    private function applyOverride(Quote $q): Quote
    {
        if (! isset($this->overrides[$q->slug])) {
            return $q;
        }

        return new Quote($q->slug, (float) $this->overrides[$q->slug], 'override', CarbonImmutable::now(), false);
    }

    private function withBubble(string $slug, float $bubble): void
    {
        $q = $this->quotes[$slug];
        $this->quotes[$slug] = new Quote($q->slug, $q->price, $q->origin, $q->at, $q->stale, round($bubble, 5));
    }

    private function s(string $key): float
    {
        return (float) ($this->settings[$key] ?? 0);
    }

    private function round(float $price, string $kind): float
    {
        $step = (float) ($this->settings["round.{$kind}"] ?? 1);

        return $step > 0 ? round($price / $step) * $step : round($price);
    }
}
