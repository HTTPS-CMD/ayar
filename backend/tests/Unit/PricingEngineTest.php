<?php

use App\Pricing\Data\ResolvedInput;
use App\Pricing\PricingEngine;
use App\Pricing\Sym;
use Carbon\CarbonImmutable;

function inputs(array $prices, bool $stale = false): array
{
    $at = CarbonImmutable::parse('2026-12-15 12:00:00');
    $out = [];
    foreach ($prices as $symbol => $price) {
        $out[$symbol] = new ResolvedInput($symbol, $price, 'test', $at, $stale);
    }

    return $out;
}

const SETTINGS = [
    'bubble.silver-999-9' => 0.02,
    'adj.silver-995' => 0.0,
    'adj.silver-925' => -0.01,
    'adj.silver-shot' => 0.01,
    'adj.silver-raw' => -0.04,
    'bubble.silver-havaleh' => 0.008,
    'spread.silver-buy-925' => 0.04,
    'spread.silver-buy-scrap' => 0.11,
    'bubble.gold-18' => 0.0,
    'round.silver' => 100,
    'round.gold' => 1000,
];

it('builds the global gram from ounce × USDT / 31.1035', function () {
    $q = (new PricingEngine)->compute(inputs([Sym::XAG_USD => 40.0, Sym::USDT_IRT => 300_000]), SETTINGS);

    expect($q['silver-gram-global']->price)->toEqualWithDelta(40 * 300_000 / 31.1035, 0.001)
        ->and($q['silver-kilo-usd']->price)->toEqualWithDelta(40 * 32.1507, 0.001);
});

it('prices each silver purity with the bubble and rounds to the setting', function () {
    $q = (new PricingEngine)->compute(inputs([Sym::XAG_USD => 40.0, Sym::USDT_IRT => 300_000]), SETTINGS);
    $gram = 40 * 300_000 / 31.1035;

    $p9999 = round($gram * 0.9999 * 1.02 / 100) * 100;
    $bEff = $p9999 / ($gram * 0.9999) - 1;   // other purities follow 999.9's bubble after rounding

    expect($q['silver-999-9']->price)->toBe($p9999)
        ->and($q['silver-995']->price)->toBe(round($gram * 0.995 * (1 + $bEff) / 100) * 100)
        ->and($q['silver-925']->price)->toBe(round($gram * 0.925 * (1 + $bEff - 0.01) / 100) * 100)
        ->and($q['silver-999-9']->bubble)->toEqualWithDelta(0.02, 0.0005)
        ->and($q['silver-999-9']->origin)->toBe('formula');
});

it('derives buy prices with the spread and havaleh with its bubble', function () {
    $q = (new PricingEngine)->compute(inputs([Sym::XAG_USD => 40.0, Sym::USDT_IRT => 300_000]), SETTINGS);
    $gram = 40 * 300_000 / 31.1035;

    expect($q['silver-buy-925']->price)->toBe(round($q['silver-925']->price * 0.96 / 100) * 100)
        ->and($q['silver-havaleh']->price)->toBe(round($gram * 1.008 / 100) * 100)
        ->and($q['silver-havaleh-kilo']->price)->toBe($q['silver-havaleh']->price * 1000)
        ->and($q['silver-shot']->price)->toBe(round($q['silver-999-9']->price * 1.01 / 100) * 100);
});

it('lets a manual 999.9 price flow into the other purities', function () {
    $gram = 40 * 300_000 / 31.1035;
    $manual = 400_000.0;
    $q = (new PricingEngine)->compute(inputs([Sym::XAG_USD => 40.0, Sym::USDT_IRT => 300_000]), SETTINGS, ['silver-999-9' => $manual]);
    $bEff = $manual / ($gram * 0.9999) - 1;

    expect($q['silver-999-9']->price)->toBe($manual)
        ->and($q['silver-999-9']->origin)->toBe('override')
        ->and($q['silver-999-9']->bubble)->toEqualWithDelta($bEff, 0.00001)
        ->and($q['silver-995']->price)->toBe(round($gram * 0.995 * (1 + $bEff) / 100) * 100);
});

it('uses the Iranian gold source and falls back to the formula without it', function () {
    $engine = new PricingEngine;
    $withSource = $engine->compute(inputs([Sym::XAU_USD => 3700.0, Sym::USDT_IRT => 300_000, Sym::GOLD18_IRT => 25_000_000]), SETTINGS);
    $without = $engine->compute(inputs([Sym::XAU_USD => 3700.0, Sym::USDT_IRT => 300_000]), SETTINGS);
    $auGram = 3700 * 300_000 / 31.1035;

    expect($withSource['gold-18']->price)->toBe(25_000_000.0)
        ->and($withSource['gold-18']->origin)->toBe('test')
        ->and($withSource['gold-24']->price)->toBe(round(25_000_000 / 0.75 / 1000) * 1000)
        ->and($without['gold-18']->price)->toBe(round($auGram * 0.75 / 1000) * 1000)
        ->and($without['gold-18']->origin)->toBe('formula');
});

it('computes the gold/silver ratio and skips what it cannot build', function () {
    $q = (new PricingEngine)->compute(inputs([Sym::XAU_USD => 3600.0, Sym::XAG_USD => 40.0]), SETTINGS);

    expect($q['gold-silver-ratio']->price)->toBe(90.0)
        ->and($q)->not->toHaveKey('silver-999-9')      // no USDT, no Iranian silver price
        ->and($q)->not->toHaveKey('gold-18');
});

it('marks prices built on a stale input as stale', function () {
    $q = (new PricingEngine)->compute(inputs([Sym::XAG_USD => 40.0, Sym::USDT_IRT => 300_000], stale: true), SETTINGS);

    expect($q['silver-999-9']->stale)->toBeTrue();
});

it('publishes the coins, extra currencies and ether straight from their inputs', function () {
    $q = (new PricingEngine)->compute(inputs([
        Sym::COIN_BAHAR_IRT => 247_000_400.0, Sym::PARSIAN_200_IRT => 5_386_050.0, Sym::TRY_IRT => 5_640.0, Sym::ETH_IRT => 395_726_560.0,
    ]), SETTINGS);

    expect($q['coin-bahar']->price)->toBe(247_000_000.0)   // gold rounding
        ->and($q['parsian-200']->price)->toBe(5_386_050.0)  // no rounding
        ->and($q['try']->price)->toBe(5_640.0)
        ->and($q['eth']->origin)->toBe('test')
        ->and($q)->not->toHaveKey('cny');
});
