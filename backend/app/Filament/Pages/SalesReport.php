<?php

namespace App\Filament\Pages;

use App\Filament\Sales\Widgets\RevenueChart;
use App\Filament\Sales\Widgets\SalesStats;
use App\Filament\Sales\Widgets\TopProducts;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class SalesReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $title = 'گزارش فروش';

    protected static string|\UnitEnum|null $navigationGroup = \App\Providers\Filament\AdminPanelProvider::GROUP_SALES;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'sales-report';

    protected string $view = 'filament.pages.sales-report';

    protected function getHeaderWidgets(): array
    {
        return [SalesStats::class, RevenueChart::class, TopProducts::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
