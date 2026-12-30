<?php

namespace App\Filament\Widgets\Dashboard;



class TopProductsList extends ReportWidget
{
    protected string $view = 'filament.widgets.dashboard.top-products';

    protected int|string|array $columnSpan = 1;

    protected int $skeletonLines = 5;

    protected function data(): array
    {
        $rows = $this->report()->topProducts(6);
        $max = max(array_column($rows, 'revenue') ?: [1]);

        return ['rows' => $rows, 'max' => $max ?: 1];
    }
}
