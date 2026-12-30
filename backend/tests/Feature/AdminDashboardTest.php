<?php

use App\Admin\CsvExport;
use App\Admin\SiteMaintenance;
use App\Filament\Widgets\Dashboard as W;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellRequest;
use App\Models\User;
use App\Pricing\PriceService;
use App\Shop\Reports\DashboardReport;
use Carbon\CarbonImmutable;
use Database\Seeders\PricingSeeder;
use Database\Seeders\ShopSeeder;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

function paidOrder(User $user, int $total, string $paidAt, string $slug = 'silver-999-9'): Order
{
    $order = Order::forceCreate([
        'code' => 'AY-'.uniqid(), 'user_id' => $user->id, 'total' => $total, 'status' => 'paid', 'paid_at' => $paidAt,
        'created_at' => $paidAt, 'delivery_method' => 'pickup', 'recipient_name' => 'خریدار', 'recipient_mobile' => '09120000001', 'national_code' => '1234567891',
    ]);
    $product = Product::first();
    $order->items()->create([
        'product_id' => $product->id, 'name_fa' => $product->name_fa, 'base_slug' => $slug, 'weight_grams' => 100,
        'quantity' => 1, 'purity' => 999.9, 'base_rate' => 1, 'unit_price' => $total, 'line_total' => $total, 'wage_pct' => 0, 'fixed_fee' => 0,
    ]);

    return $order;
}

beforeEach(function () {
    $this->seed([PricingSeeder::class, ShopSeeder::class]);
    $this->admin = User::forceCreate(['name' => 'Admin', 'email' => 'a@ayar.test', 'password' => 'x', 'is_admin' => true]);
});

it('sums the period, compares it with the one before and splits gold from silver', function () {
    $buyer = User::factory()->create();
    paidOrder($buyer, 2_000_000, '2026-12-18 10:00:00');
    paidOrder($buyer, 3_000_000, '2026-12-19 21:30:00', 'gold-18');
    paidOrder($buyer, 1_000_000, '2026-12-05 12:00:00');   // the week before

    $report = new DashboardReport(['range' => '7'], CarbonImmutable::parse('2026-12-20 12:00:00', 'Asia/Tehran'));
    $now = $report->current();
    expect($now['orders'])->toBe(2)->and($now['revenue'])->toBe(5_000_000)
        ->and($report->previous()['revenue'])->toBe(0);

    $series = $report->series();
    expect(array_sum(array_column($series, 'silver')))->toBe(2_000_000)
        ->and(array_sum(array_column($series, 'gold')))->toBe(3_000_000);

    $gold = new DashboardReport(['range' => '7', 'metal' => 'gold'], CarbonImmutable::parse('2026-12-20 12:00:00', 'Asia/Tehran'));
    expect($gold->current()['revenue'])->toBe(3_000_000);

    // Saturday 21:30 Tehran lands on row 0 (Saturday), hour 21.
    expect($report->heatmap()[0][21])->toBe(1);
});

it('renders the dashboard and every one of its widgets', function () {
    $this->actingAs($this->admin);
    paidOrder(User::factory()->create(), 2_000_000, now()->subDay()->toDateTimeString());

    $this->get('/admin')->assertOk()->assertSee('نمای کلی فروشگاه');

    foreach ([W\KpiOverview::class, W\NeedsAttention::class, W\TopProductsList::class, W\CheckoutFunnel::class, W\OrderHeatmap::class,
        W\RecentOrders::class, W\LatestCustomers::class, W\LowStock::class, W\RevenueTrend::class, W\MetalMix::class,
        W\OrderStatus::class, W\SalesByMake::class, W\PaymentOutcomes::class] as $widget) {
        Livewire::test($widget, ['pageFilters' => ['range' => '30', 'status' => 'sold']])->assertOk()->assertDontSee('بارگذاری این بخش ممکن نشد');
    }
    Livewire::test(W\KpiOverview::class, ['pageFilters' => ['range' => '30']])->assertSee('فروش')->assertSee('منتظر رسیدگی');
});

it('finds records for the command palette and keeps it to admins', function () {
    $this->actingAs(User::factory()->create())->getJson('/admin/palette?q=شمش')->assertForbidden();
    $this->actingAs($this->admin)->getJson('/admin/palette?q=شمش')->assertOk()->assertJsonPath('results.0.group', 'محصولات');
});

it('clears the cache but keeps the live prices', function () {
    Cache::forever(PriceService::SNAPSHOT_KEY, ['quotes' => ['x' => 1]]);
    Cache::put('something', 'old', 600);

    app(SiteMaintenance::class)->clearCache();

    expect(Cache::get('something'))->toBeNull()
        ->and(Cache::get(PriceService::SNAPSHOT_KEY))->toBe(['quotes' => ['x' => 1]]);
});

it('shows the system page and only serves real backup files', function () {
    $this->actingAs($this->admin)->get('/admin/system')->assertOk()->assertSee('پایگاه داده');
    $this->get('/admin/system/backups/..%2F.env')->assertNotFound();
    $this->get('/admin/system/backups/ayar-2026-01-01.dump')->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/admin/system/backups/ayar-2026-01-01.dump')->assertForbidden();
});

it('writes CSV with Persian text and defuses spreadsheet formulas', function () {
    $response = CsvExport::download('t', ['نام' => 'name'], [(object) ['name' => 'نقره'], (object) ['name' => '=HYPERLINK("x")']]);
    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toStartWith("\xEF\xBB\xBF")->toContain('نقره')->toContain("'=HYPERLINK");
});

it('tells the admins when an order is paid or someone asks to sell', function () {
    $order = Order::forceCreate(['code' => 'AY-N-1', 'user_id' => $this->admin->id, 'total' => 1000, 'delivery_method' => 'pickup',
        'recipient_name' => 'x', 'recipient_mobile' => '09120000001', 'national_code' => '1234567891']);
    $order->update(['status' => 'paid', 'paid_at' => now()]);
    SellRequest::create(['code' => 'SR-N', 'name' => 'y', 'mobile' => '09120000002', 'metal' => 'silver', 'form' => 'bar', 'weight_grams' => 10]);

    expect($this->admin->notifications()->count())->toBe(2);
});
