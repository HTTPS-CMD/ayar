<?php

use App\Growth\PriceAlertChecker;
use App\Jobs\SendSms;
use App\Models\Instrument;
use App\Models\Order;
use App\Models\Post;
use App\Models\PriceAlert;
use App\Models\SellRequest;
use App\Models\User;
use App\Pricing\PriceService;
use App\Shop\Reports\SalesReport;
use Carbon\CarbonImmutable;
use Database\Seeders\GrowthSeeder;
use Database\Seeders\PricingSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

function snapshot(array $prices, bool $stale = false): array
{
    return array_map(fn ($p) => ['price' => $p, 'at' => now()->toIso8601String(), 'stale' => $stale], $prices);
}

beforeEach(function () {
    $this->seed([PricingSeeder::class, GrowthSeeder::class]);
    Cache::forever(PriceService::SNAPSHOT_KEY, ['quotes' => snapshot(['silver-999-9' => 400_000, 'gold-18' => 25_000_000, 'xag-usd' => 42.5])]);
    $this->user = User::create(['mobile' => '09120000001']);
    Queue::fake();
});

// ── Sell to Ayar ───────────────────────────────────────────────

it('takes a sell request, records the rate of the moment and tells the staff', function () {
    $this->postJson('/api/v1/sell-requests', [
        'name' => 'فروشنده', 'mobile' => '۰۹۱۲۳۳۳۴۴۴۴', 'metal' => 'silver', 'form' => 'scrap', 'weight_grams' => 1250.5, 'purity' => '۹۹۰',
    ])->assertCreated()->assertJsonStructure(['code']);

    $s = SellRequest::first();
    expect($s->mobile)->toBe('09123334444')->and($s->quoted_rate)->toBe(400_000)->and($s->status)->toBe('new');
    Queue::assertPushed(SendSms::class, fn ($job) => $job->toAdmins && $job->template === 'admin_sell_request');
});

it('rejects bad sell requests, bots and floods', function () {
    $ok = ['name' => 'فروشنده', 'mobile' => '09123334444', 'metal' => 'silver', 'form' => 'bar', 'weight_grams' => 100];
    // invalid attempts from another visitor (they count toward that visitor's limit, not this one's)
    $bot = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9']);
    $bad = ['mobile' => '09125556666'] + $ok;
    $bot->postJson('/api/v1/sell-requests', ['metal' => 'platinum'] + $bad)->assertUnprocessable()->assertJsonValidationErrors('metal');
    $bot->postJson('/api/v1/sell-requests', ['mobile' => '0212'] + $ok)->assertUnprocessable()->assertJsonValidationErrors('mobile');
    $bot->postJson('/api/v1/sell-requests', ['website' => 'spam.example'] + $bad)->assertUnprocessable();
    expect(SellRequest::count())->toBe(0);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1']);

    foreach (range(1, 3) as $_) {
        $this->postJson('/api/v1/sell-requests', $ok)->assertCreated();
    }
    $this->postJson('/api/v1/sell-requests', $ok)->assertStatus(429);   // 3 a day per mobile
});

// ── Price alerts ────────────────────────────────────────────────

it('creates alerts with the direction taken from the current price', function () {
    $this->actingAs($this->user);
    $this->postJson('/api/v1/alerts', ['slug' => 'silver-999-9', 'target' => 420_000])->assertCreated()->assertJson(['direction' => 'above', 'active' => true]);
    $this->postJson('/api/v1/alerts', ['slug' => 'silver-999-9', 'target' => 380_000])->assertCreated()->assertJson(['direction' => 'below']);
    $this->postJson('/api/v1/alerts', ['slug' => 'nope', 'target' => 1])->assertUnprocessable();
    $this->getJson('/api/v1/alerts')->assertOk()->assertJsonCount(2, 'alerts');
});

it('limits active alerts and keeps them private', function () {
    $this->actingAs($this->user);
    foreach (range(1, 10) as $i) {
        $this->postJson('/api/v1/alerts', ['slug' => 'silver-999-9', 'target' => 400_000 + $i])->assertCreated();
    }
    $this->postJson('/api/v1/alerts', ['slug' => 'silver-999-9', 'target' => 500_000])->assertUnprocessable();

    $id = PriceAlert::first()->id;
    $this->actingAs(User::create(['mobile' => '09120000002']));
    $this->deleteJson("/api/v1/alerts/{$id}")->assertNotFound();
    $this->postJson('/api/v1/alerts', ['slug' => 'silver-999-9', 'target' => 1])->assertCreated();
});

it('fires an alert once when the price crosses the target', function () {
    $silver = Instrument::where('slug', 'silver-999-9')->first();
    $up = PriceAlert::create(['user_id' => $this->user->id, 'instrument_id' => $silver->id, 'direction' => 'above', 'target_price' => 410_000, 'price_at_creation' => 400_000]);
    $down = PriceAlert::create(['user_id' => $this->user->id, 'instrument_id' => $silver->id, 'direction' => 'below', 'target_price' => 390_000, 'price_at_creation' => 400_000]);
    $checker = app(PriceAlertChecker::class);

    expect($checker->check(snapshot(['silver-999-9' => 405_000])))->toBe(0);
    // a stale price never fires
    expect($checker->check(snapshot(['silver-999-9' => 420_000], stale: true)))->toBe(0);

    expect($checker->check(snapshot(['silver-999-9' => 411_000])))->toBe(1);
    expect($up->fresh()->is_active)->toBeFalse()->and($up->fresh()->triggered_price)->toBe(411_000.0)
        ->and($down->fresh()->is_active)->toBeTrue();
    Queue::assertPushed(SendSms::class, fn ($j) => $j->mobile === '09120000001' && $j->template === 'price_alert' && $j->tokens[1] === '411,000 تومان');

    // already fired: not again
    expect($checker->check(snapshot(['silver-999-9' => 415_000])))->toBe(0);
    expect($checker->check(snapshot(['silver-999-9' => 389_000])))->toBe(1);
});

// ── Magazine ───────────────────────────────────────────────────

it('serves published articles only, with a table of contents', function () {
    Post::create(['slug' => 'draft-one', 'title' => 'پیش‌نویس', 'body' => '<p>x</p>', 'status' => 'draft']);
    Post::create(['slug' => 'later', 'title' => 'بعداً', 'body' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->addDay()]);

    $list = $this->getJson('/api/v1/posts')->assertOk();
    expect(collect($list['posts'])->pluck('slug')->all())->toBe(['how-bar-price-is-calculated', 'silver-purity-guide'])
        ->and($list['categories'])->toHaveCount(1);
    $this->getJson('/api/v1/posts/draft-one')->assertNotFound();
    $this->getJson('/api/v1/posts/later')->assertNotFound();

    $post = $this->getJson('/api/v1/posts/silver-purity-guide')->assertOk();
    expect($post['toc'])->toHaveCount(3)->and($post['body'])->toContain('<h2 id="s1">')
        ->and($post['related'][0]['slug'])->toBe('how-bar-price-is-calculated');
    expect($this->getJson('/api/v1/sitemap/posts')->json('posts'))->toHaveCount(2);
});

it('strips scripts and event handlers from article HTML', function () {
    Post::create(['slug' => 'xss', 'title' => 't', 'status' => 'published', 'published_at' => now()->subMinute(),
        'body' => '<p onclick="steal()">ok</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><img src="https://ayarshemsh.ir/a.jpg" onerror="x()">']);
    $body = $this->getJson('/api/v1/posts/xss')->json('body');
    expect($body)->toContain('<p>ok</p>')->not->toContain('script')->not->toContain('onclick')->not->toContain('javascript:')->not->toContain('onerror');
});

// ── Sales report ───────────────────────────────────────────────

it('sums sales by Tehran day and metal, counting paid orders only', function () {
    $make = function (string $status, int $total, ?string $paidAt, string $base = 'silver-999-9', float $grams = 1000) {
        $o = Order::create(['code' => 'AY-'.uniqid(), 'user_id' => $this->user->id, 'status' => $status, 'total' => $total, 'paid_at' => $paidAt,
            'delivery_method' => 'pickup', 'recipient_name' => 'x', 'recipient_mobile' => '09120000001', 'national_code' => '1234567891']);
        $o->items()->create(['name_fa' => 'x', 'quantity' => 1, 'weight_grams' => $grams, 'purity' => 999.9, 'base_slug' => $base, 'base_rate' => 1,
            'wage_pct' => 0, 'fixed_fee' => 0, 'unit_price' => $total, 'line_total' => $total]);
    };
    $today = CarbonImmutable::now('Asia/Tehran')->startOfDay();
    $make('paid', 100, $today->addHour()->toIso8601String());
    $make('delivered', 50, $today->subDay()->addHours(23)->addMinutes(30)->toIso8601String(), 'gold-24', 10);  // 23:30 Tehran yesterday
    $make('failed', 999, null);
    $make('cancelled', 999, null);

    $r = app(SalesReport::class);
    $daily = $r->daily(2, $today);
    expect(array_values($daily))->toBe([50, 100])
        ->and($r->totals($today->subDays(2), $today->addDay()))->toBe(['orders' => 2, 'revenue' => 150])
        ->and($r->grams($today->subDays(2), $today->addDay()))->toBe(['silver' => 1000.0, 'gold' => 10.0])
        ->and($r->paymentSuccessRate($today->subDays(2), $today->addDay()))->toBe(0.5);
});
