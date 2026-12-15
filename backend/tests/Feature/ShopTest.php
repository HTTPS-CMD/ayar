<?php

use App\Models\Order;
use App\Models\Payment;
use App\Models\PriceLock;
use App\Models\Product;
use App\Models\User;
use App\Pricing\PriceService;
use App\Shop\Gateway\PaymentGateway;
use App\Sms\SmsSender;
use App\Support\Mobile;
use Database\Seeders\PricingSeeder;
use Database\Seeders\ShopSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** In-memory gateway: records what the shop asked for, answers as told. */
class FakeGateway implements PaymentGateway
{
    public bool $verifies = true;

    public int $verifyCalls = 0;

    public function start(Order $order, Payment $payment): array
    {
        $payment->update(['transaction_id' => 'T'.$payment->id]);

        return ['action' => 'https://gateway.test/start/T'.$payment->id, 'method' => 'GET', 'inputs' => []];
    }

    public function verify(Payment $payment): array
    {
        $this->verifyCalls++;
        if (! $this->verifies) {
            throw new App\Shop\Gateway\PaymentRejected('not paid');
        }

        return ['reference_id' => 'REF-'.$payment->id, 'card_pan' => '6037****1234'];
    }
}

function setSilver(float $gram, float $gold24 = 33_000_000): void
{
    $q = fn ($p) => ['price' => $p, 'at' => now()->toIso8601String(), 'stale' => false];
    Cache::forever(PriceService::SNAPSHOT_KEY, ['quotes' => [
        'silver-999-9' => $q($gram), 'silver-995' => $q($gram * 0.995), 'silver-925' => $q($gram * 0.925),
        'gold-24' => $q($gold24), 'gold-18' => $q($gold24 * 0.75),
    ]]);
    app()->forgetScopedInstances();
}

beforeEach(function () {
    $this->seed([PricingSeeder::class, ShopSeeder::class]);
    setSilver(400_000);
    $this->gateway = new FakeGateway;
    $this->app->instance(PaymentGateway::class, $this->gateway);
    $this->kilo = Product::where('slug', 'ayar-silver-1kg-cast')->first();
    $this->user = User::create(['mobile' => '09120000001']);
    $this->form = [
        'delivery_method' => 'pickup', 'recipient_name' => 'مشتری آزمایشی',
        'recipient_mobile' => '۰۹۱۲۰۰۰۰۰۰۱', 'national_code' => '1234567891',
    ];
});

it('prices a product from the live rate: W × rate × (1+m) + F, rounded', function () {
    $res = $this->getJson('/api/v1/products/ayar-silver-1kg-cast')->assertOk();

    // 1000 g × 400,000 × 1.022 = 408,800,000
    expect($res['price'])->toBe(408_800_000)
        ->and($res['breakdown']['metal_value'])->toEqual(400_000_000)
        ->and($res['breakdown']['wage'])->toEqual(8_800_000);

    $minted = $this->getJson('/api/v1/products/ayar-silver-100g-minted')->json();
    // 100 × 400,000 × 1.12 + 300,000 = 45,100,000
    expect($minted['price'])->toBe(45_100_000);

    $gold = $this->getJson('/api/v1/products/ayar-gold-10g-minted')->json();
    // 995 gold is priced on gold 24: 10 × 33,000,000 × 1.03 + 500,000
    expect($gold['price'])->toBe(340_400_000);
});

it('filters and sorts the catalogue', function () {
    expect($this->getJson('/api/v1/products?metal=gold')->json('products'))->toHaveCount(2);
    $prices = collect($this->getJson('/api/v1/products?metal=silver&sort=-price')->json('products'))->pluck('price');
    expect($prices->all())->toBe($prices->sortDesc()->values()->all());
    $this->getJson('/api/v1/products?metal=platinum')->assertUnprocessable();
});

it('signs in with an SMS code', function () {
    Log::spy();
    $this->postJson('/api/v1/auth/otp', ['mobile' => '+98 912 000 0002'])->assertOk()->assertJson(['mobile' => '09120000002']);

    $code = null;
    Log::shouldHaveReceived('info')->withArgs(function ($msg) use (&$code) {
        if (preg_match('/SMS to 09120000002 \[otp\]: (\d{5})/', $msg, $m)) {
            $code = $m[1];
        }

        return true;
    });

    // a second code within a minute is refused
    $this->postJson('/api/v1/auth/otp', ['mobile' => '09120000002'])->assertStatus(429);

    $this->postJson('/api/v1/auth/verify', ['mobile' => '09120000002', 'code' => '00000'])->assertUnprocessable();
    $token = $this->postJson('/api/v1/auth/verify', ['mobile' => '09120000002', 'code' => $code])->assertOk()->json('token');

    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJson(['mobile' => '09120000002']);
    // the code works only once
    $this->postJson('/api/v1/auth/verify', ['mobile' => '09120000002', 'code' => $code])->assertUnprocessable();
});

it('locks out a code after five wrong tries', function () {
    $this->postJson('/api/v1/auth/otp', ['mobile' => '09120000003'])->assertOk();
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/auth/verify', ['mobile' => '09120000003', 'code' => '11111']);
    }
    $this->postJson('/api/v1/auth/verify', ['mobile' => '09120000003', 'code' => '11111'])
        ->assertUnprocessable()->assertJsonPath('errors.code.0', 'تعداد تلاش‌ها زیاد بود. دوباره درخواست کد بدهید.');
});

it('needs a sign-in to check out', function () {
    $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => 1, 'quantity' => 1]]])->assertUnauthorized();
});

it('locks the price, takes payment and records the purchase prices for ever', function () {
    $this->actingAs($this->user);

    $lock = $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => $this->kilo->id, 'quantity' => 2]]])
        ->assertCreated()->json();
    expect($lock['total'])->toBe(817_600_000)->and($lock['seconds_left'])->toBeGreaterThan(290);

    // the market moves a little (under 2%): the locked price still holds
    setSilver(404_000);
    $res = $this->postJson('/api/v1/checkout/orders', $this->form + ['lock_id' => $lock['lock_id']])->assertCreated()->json();
    expect($res['order']['total'])->toBe(817_600_000)
        ->and($res['payment']['action'])->toStartWith('https://gateway.test/start/');

    $order = Order::where('code', $res['order']['code'])->first();
    expect($order->status)->toBe('pending_payment')
        ->and($this->kilo->fresh()->stock)->toBe(6)           // reserved
        ->and($order->recipient_mobile)->toBe('09120000001');

    // the gateway sends the customer back; we verify server-side
    $payment = $order->payments()->first();
    $this->get("/api/v1/payments/callback?trackId={$payment->transaction_id}&success=1&status=2")
        ->assertRedirectContains("/checkout/result?order={$order->code}&status=paid");

    $order->refresh();
    expect($order->status)->toBe('paid')->and($order->paid_at)->not->toBeNull()
        ->and($payment->fresh()->reference_id)->toBe('REF-'.$payment->id);

    $item = $order->items()->first();
    expect($item->unit_price)->toEqual(408_800_000)
        ->and($item->base_rate)->toEqual(400_000)
        ->and($item->reference_999_rate)->toEqual(400_000);

    // a repeated callback does not verify again
    $this->get("/api/v1/payments/callback?trackId={$payment->transaction_id}&success=1")->assertRedirect();
    expect($this->gateway->verifyCalls)->toBe(1);

    // the buyer's details are remembered
    expect($this->user->fresh()->national_code)->toBe('1234567891');

    // orders and the invoice PDF
    $this->getJson('/api/v1/orders')->assertOk()->assertJsonPath('orders.0.code', $order->code);
    $pdf = $this->get("/api/v1/orders/{$order->code}/invoice")->assertOk();
    expect($pdf->headers->get('content-type'))->toBe('application/pdf')
        ->and(substr($pdf->getContent(), 0, 5))->toBe('%PDF-');
});

it('shows new prices when the market moved too far during the lock', function () {
    $this->actingAs($this->user);
    $lock = $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => $this->kilo->id, 'quantity' => 1]]])->json();

    setSilver(420_000); // +5%
    $this->postJson('/api/v1/checkout/orders', $this->form + ['lock_id' => $lock['lock_id']])
        ->assertStatus(409)->assertJson(['code' => 'price_moved']);
    expect(Order::count())->toBe(0)->and($this->kilo->fresh()->stock)->toBe(8);
});

it('refuses an expired lock', function () {
    $this->actingAs($this->user);
    $lock = $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => $this->kilo->id, 'quantity' => 1]]])->json();
    $this->travel(301)->seconds();

    $this->postJson('/api/v1/checkout/orders', $this->form + ['lock_id' => $lock['lock_id']])
        ->assertUnprocessable()->assertJsonValidationErrors('lock_id');
});

it('does not let one customer use another customer\'s lock', function () {
    $lock = PriceLock::create(['user_id' => $this->user->id, 'items' => [], 'total' => 1, 'expires_at' => now()->addMinutes(5)]);
    $this->actingAs(User::create(['mobile' => '09120000009']));
    $this->postJson('/api/v1/checkout/orders', $this->form + ['lock_id' => $lock->id])->assertNotFound();
});

it('refuses more than the stock', function () {
    $this->actingAs($this->user);
    $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => $this->kilo->id, 'quantity' => 9]]])
        ->assertUnprocessable()->assertJsonValidationErrors('items.0');
});

it('returns the stock when payment fails or the order expires', function () {
    $this->actingAs($this->user);
    $make = function () {
        $lock = $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => $this->kilo->id, 'quantity' => 3]]])->json();

        return Order::where('code', $this->postJson('/api/v1/checkout/orders', $this->form + ['lock_id' => $lock['lock_id']])->json('order.code'))->first();
    };

    // cancelled at the gateway
    $order = $make();
    expect($this->kilo->fresh()->stock)->toBe(5);
    $this->get('/api/v1/payments/callback?trackId='.$order->payments()->first()->transaction_id.'&success=0&status=3')
        ->assertRedirectContains('status=failed');
    expect($order->fresh()->status)->toBe('failed')->and($this->kilo->fresh()->stock)->toBe(8)
        ->and($this->gateway->verifyCalls)->toBe(0);

    // "success" from the browser, but the server-side check says no
    $this->gateway->verifies = false;
    $order = $make();
    $this->get('/api/v1/payments/callback?trackId='.$order->payments()->first()->transaction_id.'&success=1')
        ->assertRedirectContains('status=failed');
    expect($order->fresh()->status)->toBe('failed')->and($this->kilo->fresh()->stock)->toBe(8);

    // left unpaid
    $order = $make();
    $this->travel(31)->minutes();
    $this->artisan('orders:expire')->assertSuccessful();
    expect($order->fresh()->status)->toBe('cancelled')->and($this->kilo->fresh()->stock)->toBe(8);
});

it('validates Iranian mobiles and national codes', function () {
    expect(Mobile::normalize('۰۹۱۲ ۳۴۵ ۶۷۸۹'))->toBe('09123456789')
        ->and(Mobile::normalize('989123456789'))->toBe('09123456789')
        ->and(Mobile::normalize('9123456789'))->toBe('09123456789')
        ->and(Mobile::normalize('0212345678'))->toBeNull()
        ->and(Mobile::validNationalCode('1234567891'))->toBeTrue()
        ->and(Mobile::validNationalCode('1234567890'))->toBeFalse()
        ->and(Mobile::validNationalCode('1111111111'))->toBeFalse();
});

it('keeps orders out of other customers\' hands', function () {
    $this->actingAs($this->user);
    $lock = $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => $this->kilo->id, 'quantity' => 1]]])->json();
    $code = $this->postJson('/api/v1/checkout/orders', $this->form + ['lock_id' => $lock['lock_id']])->json('order.code');

    $this->actingAs(User::create(['mobile' => '09120000008']));
    $this->getJson("/api/v1/orders/{$code}")->assertNotFound();
    $this->get("/api/v1/orders/{$code}/invoice")->assertNotFound();
});

it('sends the paid-order SMS to the customer', function () {
    $sms = Mockery::mock(SmsSender::class);
    $sms->shouldReceive('send')->once()->with('09120000001', 'order_paid', Mockery::type('array'));
    $sms->shouldReceive('notifyAdmins')->once();
    $this->app->instance(SmsSender::class, $sms);

    $this->actingAs($this->user);
    $lock = $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => $this->kilo->id, 'quantity' => 1]]])->json();
    $code = $this->postJson('/api/v1/checkout/orders', $this->form + ['lock_id' => $lock['lock_id']])->json('order.code');
    $tx = Order::where('code', $code)->first()->payments()->first()->transaction_id;
    $this->get("/api/v1/payments/callback?trackId={$tx}&success=1");
});

it('holds an order for review when the gateway answer is unclear, and an admin can recheck it', function () {
    $this->actingAs($this->user);
    $lock = $this->postJson('/api/v1/checkout/lock', ['items' => [['product_id' => $this->kilo->id, 'quantity' => 1]]])->json();
    $order = Order::where('code', $this->postJson('/api/v1/checkout/orders', $this->form + ['lock_id' => $lock['lock_id']])->json('order.code'))->first();
    $payment = $order->payments()->first();

    $unclear = new class extends FakeGateway
    {
        public bool $down = true;

        public function verify(Payment $payment): array
        {
            if ($this->down) {
                throw new RuntimeException('timeout');
            }

            return parent::verify($payment);
        }
    };
    $this->app->instance(PaymentGateway::class, $unclear);

    $this->get("/api/v1/payments/callback?trackId={$payment->transaction_id}&success=1")->assertRedirectContains('status=review');
    expect($order->fresh()->status)->toBe('pending_payment')->and($payment->fresh()->status)->toBe('review');

    // not cancelled by the expiry job, stock still held
    $this->travel(2)->hours();
    $this->artisan('orders:expire');
    expect($order->fresh()->status)->toBe('pending_payment')->and($this->kilo->fresh()->stock)->toBe(7);

    $unclear->down = false;
    expect(app(App\Shop\CheckoutService::class)->recheck($payment->fresh())->status)->toBe('paid');
});

it('verifies Zibal directly, also without a refNumber', function () {
    $this->app->forgetInstance(PaymentGateway::class);
    $this->app->bind(PaymentGateway::class, App\Shop\Gateway\ShetabitGateway::class);
    Http::fake(['gateway.zibal.ir/v1/verify' => Http::sequence()
        ->push(['result' => 100, 'amount' => 4_088_000_000, 'refNumber' => null, 'cardNumber' => '6219****0000'])
        ->push(['result' => 102, 'message' => 'not paid'])]);

    $order = Order::create(['code' => 'AY-T-1', 'user_id' => $this->user->id, 'total' => 408_800_000, 'delivery_method' => 'pickup', 'recipient_name' => 'x', 'recipient_mobile' => '09120000001', 'national_code' => '1234567891']);
    $p = $order->payments()->create(['gateway' => 'zibal', 'amount' => 408_800_000, 'transaction_id' => '555']);
    expect(app(App\Shop\CheckoutService::class)->verify($p->fresh(), true)->status)->toBe('paid')
        ->and($p->fresh()->reference_id)->toBe('555');

    $order2 = Order::create(['code' => 'AY-T-2', 'user_id' => $this->user->id, 'total' => 1000, 'delivery_method' => 'pickup', 'recipient_name' => 'x', 'recipient_mobile' => '09120000001', 'national_code' => '1234567891']);
    $p2 = $order2->payments()->create(['gateway' => 'zibal', 'amount' => 1000, 'transaction_id' => '556']);
    expect(app(App\Shop\CheckoutService::class)->verify($p2->fresh(), true)->status)->toBe('failed');
});
