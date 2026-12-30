<?php

namespace App\Filament\Widgets\Dashboard;

use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class PaymentOutcomes extends ChartWidget
{
    use ThemedChart;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'نتیجهٔ پرداخت‌ها';

    protected ?string $maxHeight = '260px';

    private const LABELS = ['paid' => 'موفق', 'failed' => 'ناموفق یا لغو', 'review' => 'نیاز به بررسی', 'pending' => 'در درگاه'];

    private const COLORS = ['paid' => '#2F9A69', 'failed' => '#CC4B3C', 'review' => '#E2BD62', 'pending' => '#B9AE9C'];

    private array $rows = [];

    public function getDescription(): ?string
    {
        $this->rows = $this->report()->paymentBreakdown();

        return $this->emptyDescription(! $this->rows, 'هر بار رفتن به درگاه بانک یک پرداخت است');
    }

    protected function getData(): array
    {
        $rows = $this->rows ?: $this->report()->paymentBreakdown();

        return [
            'labels' => array_map(fn ($s) => self::LABELS[$s] ?? $s, array_keys($rows)),
            'datasets' => [[
                'label' => 'پرداخت', 'data' => array_values($rows),
                'backgroundColor' => array_map(fn ($s) => self::COLORS[$s] ?? '#999', array_keys($rows)),
                'borderWidth' => 0, 'hoverOffset' => 6, 'spacing' => 2, 'borderRadius' => 4,
            ]],
        ];
    }

    protected function getOptions(): RawJs
    {
        return $this->themedOptions("cutout: '68%',", money: false, axes: false);
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
