<?php

use App\Pricing\Adapters\NerkhAdapter;
use App\Pricing\SourceHttp;
use App\Pricing\Sym;
use Illuminate\Support\Facades\Http;

function nerkhItem(string $current, string $update = '1405-09-25 17:56:40'): array
{
    return ['min' => [], 'max' => [], 'ch_24h_percent' => 1.2, 'current' => $current, 'update' => $update];
}

it('maps the nerkh V2 payload to our symbols and sends the token as a bearer header', function () {
    config(['services.prices.nerkh_token' => 'test-token', 'services.prices.nerkh_base_url' => 'https://api.nerkh.io']);
    Http::fake(['api.nerkh.io/*' => Http::response(['data' => [
        'message' => 'Success', 'status' => 200, 'timestamp' => 1797431267,
        'gold' => ['GOLD18K' => nerkhItem('25149000'), 'SEKE_BAHAR' => nerkhItem('247000000'), 'SEKE_PRS500' => nerkhItem('13458500'), 'OUNCE_SILVER' => nerkhItem('42')],
        'currency' => ['USD' => nerkhItem('288900'), 'TRY' => nerkhItem('5640'), 'QAR' => nerkhItem('78580')],
        'crypto' => ['ETH' => nerkhItem('395726560'), 'USDT' => nerkhItem('0')],
    ]])]);

    $quotes = collect((new NerkhAdapter)->fetch(new SourceHttp))->keyBy('symbol');

    expect($quotes->keys()->sort()->values()->all())->toBe([
        Sym::COIN_BAHAR_IRT, Sym::ETH_IRT, Sym::GOLD18_IRT, Sym::PARSIAN_500_IRT, Sym::TRY_IRT, Sym::USD_IRT, Sym::XAG_USD,
    ])
        ->and($quotes[Sym::GOLD18_IRT]->price)->toBe(25149000.0)
        ->and($quotes[Sym::USD_IRT]->source)->toBe('nerkh')
        ->and($quotes[Sym::USD_IRT]->at->setTimezone('Asia/Tehran')->toDateTimeString())->toBe('2026-12-16 17:56:40');

    Http::assertSent(fn ($r) => $r->url() === 'https://api.nerkh.io/v2/prices/json/all'
        && $r->hasHeader('Authorization', 'Bearer test-token'));
});

it('fails loudly without a token or on an error body', function () {
    config(['services.prices.nerkh_token' => null]);
    expect(fn () => (new NerkhAdapter)->fetch(new SourceHttp))->toThrow(RuntimeException::class, 'NERKH_API_TOKEN');

    config(['services.prices.nerkh_token' => 'x']);
    Http::fake(['api.nerkh.io/*' => Http::response(['error' => 'QuotaExceeded'], 460)]);
    expect(fn () => (new NerkhAdapter)->fetch(new SourceHttp))->toThrow(RuntimeException::class, 'HTTP 460');
});

it('reads a Jalali Tehran time and rejects nonsense', function () {
    expect(NerkhAdapter::jalali('1405-01-01 00:00:00')->setTimezone('Asia/Tehran')->toDateString())->toBe('2026-03-21')
        ->and(NerkhAdapter::jalali('not a date'))->toBeNull()
        ->and(NerkhAdapter::jalali(null))->toBeNull();
});
