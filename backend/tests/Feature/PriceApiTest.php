<?php

use App\Models\Instrument;
use App\Models\PriceOverride;
use App\Models\PriceSource;
use App\Models\User;
use App\Pricing\PriceService;
use Carbon\CarbonImmutable;
use Database\Seeders\PricingSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->nobitexDown = false;
    $this->seed(PricingSeeder::class);
    PriceSource::query()->update(['via_relay' => false]);
    Http::preventStrayRequests();
    Http::fake([
        'api.gold-api.com/price/XAU' => Http::response(['price' => 3700, 'updatedAt' => now()->toIso8601String()]),
        'api.gold-api.com/price/XAG' => Http::response(['price' => 40, 'updatedAt' => now()->toIso8601String()]),
        'apiv2.nobitex.ir/*' => fn () => test()->nobitexDown
            ? Http::response('down', 500)
            : Http::response(['status' => 'ok', 'stats' => ['usdt-rls' => ['latest' => '3000000']]]),
        'api.priceto.day/v1/latest/irr/gold-18k' => Http::response(['success' => true, 'price' => 250_000_000, 'time' => now()->toIso8601String()]),
        'api.priceto.day/*' => Http::response(['error' => 'no'], 404),
    ]);
});

it('collects, computes and serves prices', function () {
    $service = app(PriceService::class);
    $report = $service->collect(true);
    $service->publish();

    expect($report['gold_api'])->toBeNull()->and($report['nobitex'])->toBeNull();

    $res = $this->getJson('/api/v1/prices')->assertOk();
    $gram = 40 * 300_000 / 31.1035;

    expect($res->json('quotes.usdt.price'))->toEqual(300_000)
        ->and($res->json('quotes.silver-999-9.price'))->toEqual(round($gram * 0.9999 / 100) * 100)
        ->and($res->json('quotes.gold-18.price'))->toEqual(25_000_000)
        ->and($res->json('quotes.gold-18.origin'))->toBe('source')
        ->and($res->json('groups.0.key'))->toBe('silver');
});

it('records a failing source and keeps going', function () {
    $this->nobitexDown = true;
    $report = app(PriceService::class)->collect(true);

    expect($report['nobitex'])->toContain('500')
        ->and(PriceSource::where('key', 'nobitex')->value('failures'))->toBe(1);
});

it('serves a manual price over the formula and logs who set it', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);
    $service = app(PriceService::class);
    $service->collect(true);

    PriceOverride::create(['instrument_id' => Instrument::where('slug', 'silver-999-9')->value('id'), 'price' => 395_000]);
    $service->publish();

    $this->getJson('/api/v1/prices/silver-999-9')
        ->assertOk()
        ->assertJsonPath('price', 395000)
        ->assertJsonPath('origin', 'manual');

    $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'subject_type' => 'PriceOverride', 'action' => 'created']);
});

it('ignores an expired manual price', function () {
    $service = app(PriceService::class);
    $service->collect(true);
    PriceOverride::create(['instrument_id' => Instrument::where('slug', 'usdt')->value('id'), 'price' => 1, 'expires_at' => now()->subMinute()]);
    $service->publish();

    $this->getJson('/api/v1/prices/usdt')->assertJsonPath('origin', 'source');
});

it('writes ticks and candles and shows the change vs yesterday', function () {
    $service = app(PriceService::class);
    $service->collect(true);
    $id = Instrument::where('slug', 'usdt')->value('id');
    $service->touchCandle($id, '1d', CarbonImmutable::now()->subDay()->startOfDay(), 250_000);
    $service->publish();

    $this->assertDatabaseHas('price_ticks', ['instrument_id' => $id]);
    $this->getJson('/api/v1/prices/usdt')->assertJsonPath('change', 50000)->assertJsonPath('change_pct', 20);

    $this->getJson('/api/v1/candles/usdt?interval=1d&range=1w')
        ->assertOk()
        ->assertJsonCount(2, 'candles')
        ->assertJsonPath('candles.1.c', 300000);
});

it('calculates the value of metal at the live rate, rounded', function () {
    $service = app(PriceService::class);
    $service->collect(true);
    $service->publish();
    $rate = $this->getJson('/api/v1/prices/silver-999-9')->json('price');

    $this->getJson('/api/v1/calculator?slug=silver-999-9&grams=100')
        ->assertOk()
        ->assertJsonPath('value', fn ($v) => $v == round(100 * $rate / 1000) * 1000)
        ->assertJsonPath('fine_ounces', round(100 * 0.9999 / 31.1035, 3));

    $this->getJson('/api/v1/calculator?slug=usdt&grams=1')->assertUnprocessable();
});

it('says prices are not ready before the first run', function () {
    $this->getJson('/api/v1/prices')->assertStatus(503);
});

it('keeps non-admins out of the admin panel', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin')->assertOk();
});
