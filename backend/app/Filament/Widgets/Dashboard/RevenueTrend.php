<?php

namespace App\Filament\Widgets\Dashboard;

use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class RevenueTrend extends ChartWidget
{
    use ThemedChart;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'فروش و سفارش در طول زمان';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected ?string $maxHeight = '320px';

    private array $series = [];

    public function getDescription(): ?string
    {
        $this->series = $this->report()->series();

        return $this->emptyDescription(! array_sum(array_column($this->series, 'orders')), 'ستون‌ها مبلغ فروش (میلیون تومان)، خط تعداد سفارش');
    }

    protected function getData(): array
    {
        $s = $this->series ?: $this->report()->series();

        return [
            'labels' => array_column($s, 'label'),
            'datasets' => [
                [
                    'type' => 'line', 'label' => 'سفارش', 'data' => array_column($s, 'orders'), 'yAxisID' => 'y1',
                    'borderColor' => self::SILVER_DEEP, 'backgroundColor' => self::SILVER_DEEP, 'borderWidth' => 2,
                    'cubicInterpolationMode' => 'monotone', 'pointRadius' => 0, 'pointHoverRadius' => 4, 'pointBackgroundColor' => self::SILVER_DEEP, 'order' => 0,
                ],
                [
                    'type' => 'bar', 'label' => 'فروش', 'data' => array_column($s, 'revenue'),
                    'backgroundColor' => 'rgba(194,147,48,.75)', 'hoverBackgroundColor' => self::GOLD_HI,
                    'borderRadius' => 6, 'maxBarThickness' => 26, 'order' => 1,
                ],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                animation: { duration: 700, easing: 'easeOutQuart' },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 16, font: { family: 'Vazirmatn' } } },
                    tooltip: { rtl: true, textDirection: 'rtl', padding: 10, cornerRadius: 10, titleFont: { family: 'Vazirmatn' }, bodyFont: { family: 'Vazirmatn' },
                        callbacks: { label: (c) => ' ' + c.dataset.label + ': ' + new Intl.NumberFormat('fa-IR').format(c.parsed.y) + (c.dataset.yAxisID === 'y1' ? ' سفارش' : ' تومان') } },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 14, font: { family: 'Vazirmatn' } } },
                    y: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(160,130,70,.12)' },
                        ticks: { maxTicksLimit: 5, font: { family: 'Vazirmatn' }, callback: (v) => new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 1 }).format(v / 1e6) + ' م' } },
                    y1: { beginAtZero: true, position: 'right', border: { display: false }, grid: { display: false },
                        ticks: { precision: 0, maxTicksLimit: 5, font: { family: 'Vazirmatn' }, callback: (v) => new Intl.NumberFormat('fa-IR').format(v) } },
                },
            }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
