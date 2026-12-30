<?php

namespace App\Filament\Widgets\Dashboard;

use App\Models\Product;

class LowStock extends ReportWidget
{
    protected string $view = 'filament.widgets.dashboard.low-stock';

    protected int|string|array $columnSpan = 1;

    protected int $skeletonLines = 5;

    protected function data(): array
    {
        return ['rows' => $this->report()->lowStock(6), 'metals' => Product::METALS];
    }
}
