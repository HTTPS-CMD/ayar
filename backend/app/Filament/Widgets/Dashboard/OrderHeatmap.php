<?php

namespace App\Filament\Widgets\Dashboard;



class OrderHeatmap extends ReportWidget
{
    protected string $view = 'filament.widgets.dashboard.heatmap';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected int $skeletonLines = 5;

    protected function data(): array
    {
        $grid = $this->report()->heatmap();
        $max = max(array_map('max', $grid));

        return ['grid' => $grid, 'max' => $max, 'days' => ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه']];
    }
}
