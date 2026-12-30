<?php

namespace App\Filament\Widgets\Dashboard;

use App\Models\Product;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** Revenue by kind of bar (cast, minted, shot), gold and silver side by side. */
class SalesByMake extends ChartWidget
{
    use ThemedChart;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'فروش بر اساس نوع ساخت';

    protected ?string $maxHeight = '260px';

    private array $rows = [];

    public function getDescription(): ?string
    {
        $this->rows = $this->report()->byMake();

        return $this->emptyDescription(! $this->rows, 'مبلغ فروش (میلیون تومان)');
    }

    protected function getData(): array
    {
        $rows = $this->rows ?: $this->report()->byMake();
        $makes = array_values(array_unique(array_column($rows, 'make')));
        $value = fn (string $metal) => array_map(
            fn ($make) => array_sum(array_column(array_filter($rows, fn ($r) => $r['make'] === $make && $r['metal'] === $metal), 'revenue')),
            $makes,
        );

        return [
            'labels' => array_map(fn ($m) => Product::MAKES[$m] ?? 'سایر', $makes),
            'datasets' => [
                ['label' => 'نقره', 'data' => $value('silver'), 'backgroundColor' => 'rgba(154,164,175,.85)', 'borderRadius' => 6, 'maxBarThickness' => 20],
                ['label' => 'طلا', 'data' => $value('gold'), 'backgroundColor' => 'rgba(194,147,48,.85)', 'borderRadius' => 6, 'maxBarThickness' => 20],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return $this->themedOptions();
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
