<?php

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Resources\OrderResource;
use App\Models\Order;

class RecentOrders extends ReportWidget
{
    protected string $view = 'filament.widgets.dashboard.recent-orders';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected int $skeletonLines = 6;

    protected ?string $pollingInterval = '30s';

    protected function data(): array
    {
        $tones = ['warning' => 'gold', 'info' => 'info', 'success' => 'up', 'danger' => 'down', 'gray' => ''];

        return ['rows' => array_map(fn ($o) => $o + [
            'status_label' => Order::STATUSES[$o['status']] ?? $o['status'],
            'tone' => $tones[OrderResource::statusColor($o['status'])] ?? '',
            'url' => route('filament.admin.resources.orders.view', $o['code']),
        ], $this->report()->recentOrders(7))];
    }
}
