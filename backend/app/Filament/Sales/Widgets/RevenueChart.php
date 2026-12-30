<?php

namespace App\Filament\Sales\Widgets;

use App\Shop\Reports\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use IntlDateFormatter;

class RevenueChart extends ChartWidget
{
    protected ?string $heading = 'فروش روزانه (میلیون تومان)';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return ['14' => '۱۴ روز', '30' => '۳۰ روز', '90' => '۹۰ روز'];
    }

    protected function getData(): array
    {
        $daily = app(SalesReport::class)->daily((int) ($this->filter ?: 30));
        $fmt = new IntlDateFormatter('fa_IR@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'Asia/Tehran', IntlDateFormatter::TRADITIONAL, 'd MMM');

        return [
            'datasets' => [[
                'label' => 'فروش',
                'data' => array_map(fn ($v) => round($v / 1_000_000, 1), array_values($daily)),
                'borderColor' => '#C38A1E',
                'backgroundColor' => 'rgba(232,176,70,.15)',
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => array_map(fn ($d) => $fmt->format(CarbonImmutable::parse($d, 'Asia/Tehran')), array_keys($daily)),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
