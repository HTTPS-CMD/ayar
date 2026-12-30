<?php

namespace App\Filament\Widgets\Dashboard;

use App\Models\Order;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class OrderStatus extends ChartWidget
{
    use ThemedChart;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'وضعیت سفارش‌ها';

    protected ?string $maxHeight = '260px';

    private array $rows = [];

    public function getDescription(): ?string
    {
        $this->rows = $this->report()->statusBreakdown();

        return $this->emptyDescription(! $this->rows, 'سفارش‌های ثبت‌شده در این بازه');
    }

    protected function getData(): array
    {
        $rows = $this->rows ?: $this->report()->statusBreakdown();

        return [
            'labels' => array_map(fn ($s) => Order::STATUSES[$s] ?? $s, array_keys($rows)),
            'datasets' => [[
                'label' => 'سفارش', 'data' => array_values($rows),
                'backgroundColor' => array_map(fn ($s) => self::STATUS_COLORS[$s] ?? '#999', array_keys($rows)),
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
