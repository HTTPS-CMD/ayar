<?php

namespace App\Filament\Widgets\Dashboard;

use App\Models\Order;

class NeedsAttention extends ReportWidget
{
    protected string $view = 'filament.widgets.dashboard.needs-attention';

    protected int|string|array $columnSpan = 1;

    protected int $skeletonLines = 6;

    protected ?string $pollingInterval = '30s';

    protected function data(): array
    {
        $a = $this->report()->needsAttention();
        $orders = fn (array $f = []) => route('filament.admin.resources.orders.index', $f ? ['tableFilters' => $f] : []);

        $tasks = [
            ['n' => $a['to_process'], 'label' => 'سفارش پرداخت‌شده برای آماده‌سازی', 'icon' => 'heroicon-o-shopping-bag', 'tone' => 'gold', 'url' => $orders(['status' => ['value' => 'paid']])],
            ['n' => $a['payment_review'], 'label' => 'پرداخت نیازمند بررسی دوباره', 'icon' => 'heroicon-o-shield-exclamation', 'tone' => 'down', 'url' => $orders(['status' => ['value' => 'pending_payment']])],
            ['n' => $a['in_progress'], 'label' => 'سفارش در حال آماده‌سازی یا آمادهٔ تحویل', 'icon' => 'heroicon-o-truck', 'tone' => 'info', 'url' => $orders()],
            ['n' => $a['sell_requests'], 'label' => 'درخواست تازهٔ فروش به عیار', 'icon' => 'heroicon-o-hand-raised', 'tone' => 'gold', 'url' => route('filament.admin.resources.sell-requests.index')],
            ['n' => $a['low_stock'], 'label' => 'محصول با موجودی کم', 'icon' => 'heroicon-o-archive-box-x-mark', 'tone' => 'down', 'url' => route('filament.admin.resources.products.index', ['tableFilters' => ['low_stock' => ['isActive' => true]]])],
            ['n' => $a['manual_prices'], 'label' => 'قیمت دستی فعال', 'icon' => 'heroicon-o-pencil-square', 'tone' => 'silver', 'url' => route('filament.admin.resources.price-overrides.index')],
            ['n' => $a['stale_sources'], 'label' => 'منبع قیمت با خطا', 'icon' => 'heroicon-o-signal-slash', 'tone' => 'down', 'url' => route('filament.admin.resources.price-sources.index')],
        ];

        return ['tasks' => $tasks, 'open' => count(array_filter($tasks, fn ($t) => $t['n'] > 0))];
    }
}
