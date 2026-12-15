<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\PricingSeeder;
use Database\Seeders\ShopSeeder;

it('renders every admin page for an admin', function () {
    $this->seed([PricingSeeder::class, ShopSeeder::class]);
    $admin = User::forceCreate(['name' => 'Admin', 'email' => 'a@ayar.test', 'password' => 'x', 'is_admin' => true]);
    $order = Order::create(['code' => 'AY-T-9', 'user_id' => $admin->id, 'total' => 1000, 'delivery_method' => 'pickup', 'recipient_name' => 'x', 'recipient_mobile' => '09120000001', 'national_code' => '1234567891']);
    $order->payments()->create(['gateway' => 'zibal', 'amount' => 1000, 'status' => 'review', 'error' => 'timeout']);
    $this->actingAs($admin);

    foreach ([
        '/admin', '/admin/orders', "/admin/orders/{$order->code}", '/admin/products', '/admin/products/create',
        '/admin/products/'.Product::first()->id.'/edit', '/admin/brands', '/admin/brands/create', '/admin/customers',
        '/admin/price-overrides', '/admin/pricing-settings', '/admin/price-sources', '/admin/instruments', '/admin/audit-logs',
    ] as $url) {
        $this->get($url)->assertOk();
    }

    // column closures get their values (Filament injects by argument name)
    $this->get('/admin/orders')->assertSee('در انتظار پرداخت')->assertSee('پرداخت نیاز به بررسی دارد')->assertSee('حضوری');
    $this->get('/admin/products')->assertSee('2.2%')->assertSee('نقره');
});
