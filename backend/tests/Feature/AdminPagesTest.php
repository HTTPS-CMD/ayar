<?php

use App\Filament\Sales\Widgets\RevenueChart;
use App\Filament\Sales\Widgets\SalesStats;
use App\Filament\Sales\Widgets\TopProducts;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\SellRequest;
use App\Models\User;
use Database\Seeders\GrowthSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\ShopSeeder;
use Livewire\Mechanisms\ComponentRegistry;

it('renders every admin page for an admin', function () {
    $this->seed([PricingSeeder::class, ShopSeeder::class, GrowthSeeder::class]);
    $sell = SellRequest::create(['code' => 'SR-1', 'name' => 'x', 'mobile' => '09120000001', 'metal' => 'silver', 'form' => 'bar', 'weight_grams' => 10]);
    $admin = User::forceCreate(['name' => 'Admin', 'email' => 'a@ayar.test', 'password' => 'x', 'is_admin' => true]);
    $order = Order::create(['code' => 'AY-T-9', 'user_id' => $admin->id, 'total' => 1000, 'delivery_method' => 'pickup', 'recipient_name' => 'x', 'recipient_mobile' => '09120000001', 'national_code' => '1234567891']);
    $order->payments()->create(['gateway' => 'zibal', 'amount' => 1000, 'status' => 'review', 'error' => 'timeout']);
    $this->actingAs($admin);

    foreach ([
        '/admin', '/admin/orders', "/admin/orders/{$order->code}", '/admin/products', '/admin/products/create',
        '/admin/products/'.Product::first()->id.'/edit', '/admin/brands', '/admin/brands/create', '/admin/customers',
        '/admin/price-overrides', '/admin/sales-report', '/admin/sell-requests', "/admin/sell-requests/{$sell->id}/edit", '/admin/price-alerts', '/admin/posts', '/admin/posts/create', '/admin/posts/'.Post::first()->id.'/edit', '/admin/post-categories', '/admin/pricing-settings', '/admin/price-sources', '/admin/instruments', '/admin/audit-logs',
    ] as $url) {
        $this->get($url)->assertOk();
    }

    // column closures get their values (Filament injects by argument name)
    $this->get('/admin/orders')->assertSee('در انتظار پرداخت')->assertSee('پرداخت نیاز به بررسی دارد')->assertSee('حضوری');
    $this->get('/admin/sell-requests')->assertSee('جدید')->assertSee('شمش');
    Livewire\Livewire::test(SalesStats::class)->assertSee('فروش امروز')->assertSee('درخواست‌های فروش باز');
    Livewire\Livewire::test(RevenueChart::class)->assertSee('فروش روزانه');
    Livewire\Livewire::test(TopProducts::class)->assertSee('پرفروش‌ترین محصولات');
    $this->get('/admin/products')->assertSee('2.2%')->assertSee('نقره');
});

it('resolves the sales report widgets by name, as Livewire updates do', function () {
    $registry = app(ComponentRegistry::class);
    foreach ([SalesStats::class, RevenueChart::class, TopProducts::class] as $widget) {
        expect($registry->getClass($registry->getName($widget)))->toBe($widget);
    }
});
