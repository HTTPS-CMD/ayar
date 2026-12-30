<?php

namespace App\Filament\Widgets\Dashboard;

use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** Gold against silver, stacked per day (or hour, or week). */
class MetalMix extends ChartWidget
{
    use ThemedChart;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'طلا و نقره';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected ?string $maxHeight = '280px';

    private array $series = [];

    public function getDescription(): ?string
    {
        $this->series = $this->report()->series();
        $silver = array_sum(array_column($this->series, 'silver'));
        $gold = array_sum(array_column($this->series, 'gold'));
        $total = $silver + $gold;

        return $this->emptyDescription(! $total, $total ? sprintf('سهم نقره %s٪ و طلا %s٪ از مبلغ فروش', \App\Shop\Reports\DashboardReport::fa(round($silver / $total * 100)), \App\Shop\Reports\DashboardReport::fa(round($gold / $total * 100))) : null);
    }

    protected function getData(): array
    {
        $s = $this->series ?: $this->report()->series();

        return [
            'labels' => array_column($s, 'label'),
            'datasets' => [
                ['label' => 'نقره', 'data' => array_column($s, 'silver'), 'backgroundColor' => 'rgba(154,164,175,.85)', 'borderRadius' => 5, 'maxBarThickness' => 22, 'stack' => 'm'],
                ['label' => 'طلا', 'data' => array_column($s, 'gold'), 'backgroundColor' => 'rgba(194,147,48,.85)', 'borderRadius' => 5, 'maxBarThickness' => 22, 'stack' => 'm'],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return $this->themedOptions("elements: {}, datasets: { bar: { borderSkipped: false } },");
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
