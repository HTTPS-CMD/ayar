<?php

namespace App\Filament\Widgets\Dashboard;



class LatestCustomers extends ReportWidget
{
    protected string $view = 'filament.widgets.dashboard.latest-customers';

    protected int|string|array $columnSpan = 1;

    protected int $skeletonLines = 6;

    protected function data(): array
    {
        return ['rows' => $this->report()->latestCustomers(6)];
    }
}
