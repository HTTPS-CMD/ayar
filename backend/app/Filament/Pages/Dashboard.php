<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Dashboard as W;
use App\Filament\Widgets\LiveQuotes;
use App\Models\Order;
use App\Shop\Reports\DashboardReport;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $navigationLabel = 'نمای کلی';

    protected static ?string $title = 'نمای کلی فروشگاه';

    /** Filters live in the address bar too, so a filtered view can be bookmarked or shared. */
    protected function queryString(): array
    {
        return ['filters' => ['except' => null, 'history' => false]];
    }

    public function getSubheading(): string|Htmlable|null
    {
        return (new DashboardReport($this->filters ?? []))->periodLabel().' · به وقت تهران';
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2, 'xl' => 12])
            ->components([
                ToggleButtons::make('range')->hiddenLabel()->inline()->grouped()
                    ->options(DashboardReport::RANGES)->default('30')
                    ->columnSpan(['md' => 2, 'xl' => 6]),
                DatePicker::make('from')->label('از تاریخ (میلادی)')->native(false)->displayFormat('Y/m/d')->maxDate(now())
                    ->visible(fn (Get $get) => $get('range') === 'custom')->columnSpan(['xl' => 2]),
                DatePicker::make('to')->label('تا تاریخ (میلادی)')->native(false)->displayFormat('Y/m/d')->maxDate(now())
                    ->visible(fn (Get $get) => $get('range') === 'custom')->columnSpan(['xl' => 2]),
                Select::make('metal')->hiddenLabel()->placeholder('همهٔ فلزها')
                    ->options(['silver' => 'فقط نقره', 'gold' => 'فقط طلا'])->columnSpan(['xl' => 2]),
                Select::make('status')->hiddenLabel()->selectablePlaceholder(false)->default('sold')
                    ->options(['sold' => 'سفارش‌های فروخته‌شده', 'all' => 'همهٔ سفارش‌ها'] + Order::STATUSES)
                    ->columnSpan(['xl' => 2]),
            ]);
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'md' => 2, 'xl' => 3];
    }

    public function getWidgets(): array
    {
        return [
            W\KpiOverview::class,
            W\RevenueTrend::class,
            W\NeedsAttention::class,
            W\MetalMix::class,
            W\OrderStatus::class,
            W\TopProductsList::class,
            W\SalesByMake::class,
            W\PaymentOutcomes::class,
            W\CheckoutFunnel::class,
            W\OrderHeatmap::class,
            W\RecentOrders::class,
            W\LatestCustomers::class,
            W\LowStock::class,
            LiveQuotes::class,
        ];
    }
}
