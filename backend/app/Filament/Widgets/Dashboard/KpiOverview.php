<?php

namespace App\Filament\Widgets\Dashboard;

use App\Shop\Reports\DashboardReport as R;

/** The headline numbers for the chosen period, each against the period before it. */
class KpiOverview extends ReportWidget
{
    protected string $view = 'filament.widgets.dashboard.kpi-overview';

    protected int|string|array $columnSpan = ['default' => 'full'];

    protected ?string $placeholderHeight = '21rem';

    protected ?string $pollingInterval = '60s';

    protected function data(): array
    {
        $r = $this->report();
        $now = $r->current();
        $before = $r->previous();
        $series = $r->series();
        $attention = $r->needsAttention();
        $col = fn (string $k) => array_column($series, $k);

        $cards = [
            $this->money('فروش', 'heroicon-o-banknotes', $now['revenue'], $before['revenue'], $col('revenue')),
            $this->count('سفارش', 'heroicon-o-shopping-bag', $now['orders'], $before['orders'], $col('orders'), 'سفارش'),
            $this->money('میانگین هر سفارش', 'heroicon-o-scale', $now['aov'] ?? 0, $before['aov'] ?? 0, null, $now['aov'] === null),
            $this->count('مشتری تازه', 'heroicon-o-user-plus', $now['customers'], $before['customers'], null, 'نفر', silver: true),
            [
                'label' => 'نقرهٔ فروخته‌شده', 'icon' => 'heroicon-o-cube', 'silver' => true,
                'value' => round($now['silver_g'] / 1000, 2), 'decimals' => 2, 'unit' => 'کیلو',
                'delta' => $this->delta($now['silver_g'], $before['silver_g']),
                'note' => 'طلا: '.R::fa(number_format($now['gold_g'], 1)).' گرم',
                'spark' => $this->spark($col('silver')),
            ],
            [
                'label' => 'پرداخت موفق', 'icon' => 'heroicon-o-shield-check',
                'value' => $now['success'] === null ? null : round($now['success'] * 100), 'decimals' => 0, 'unit' => '٪',
                'delta' => $now['success'] === null || $before['success'] === null ? null : $this->points($now['success'], $before['success']),
                'note' => $now['success'] === null ? 'هنوز پرداختی تمام نشده' : 'از سفارش‌هایی که به درگاه رفتند',
            ],
            [
                'label' => 'منتظر رسیدگی', 'icon' => 'heroicon-o-clock', 'value' => $attention['to_process'], 'decimals' => 0, 'unit' => 'سفارش',
                'note' => $attention['payment_review'] ? R::fa($attention['payment_review']).' پرداخت نیاز به بررسی دارد' : 'پرداخت‌شده و هنوز آماده نشده',
                'tone' => $attention['to_process'] + $attention['payment_review'] ? 'gold' : null,
                'url' => route('filament.admin.resources.orders.index', ['tableFilters' => ['status' => ['value' => 'paid']]]),
            ],
            [
                'label' => 'موجودی کم', 'icon' => 'heroicon-o-archive-box-x-mark', 'value' => $attention['low_stock'], 'decimals' => 0, 'unit' => 'محصول',
                'note' => 'فعال با موجودی '.R::fa(R::LOW_STOCK).' یا کمتر',
                'tone' => $attention['low_stock'] ? 'down' : null,
                'url' => route('filament.admin.resources.products.index', ['tableFilters' => ['low_stock' => ['isActive' => true]]]),
            ],
        ];

        return ['cards' => $cards, 'compare' => 'نسبت به دورهٔ قبل'];
    }

    private function money(string $label, string $icon, int $now, int $before, ?array $spark, bool $none = false): array
    {
        [$value, $decimals, $unit] = match (true) {
            $now >= 1_000_000_000 => [round($now / 1_000_000_000, 2), 2, 'میلیارد تومان'],
            $now >= 1_000_000 => [round($now / 1_000_000, 1), 1, 'میلیون تومان'],
            default => [$now, 0, 'تومان'],
        };

        return [
            'label' => $label, 'icon' => $icon, 'value' => $none ? null : $value, 'decimals' => $decimals, 'unit' => $unit,
            'delta' => $none ? null : $this->delta($now, $before), 'spark' => $spark ? $this->spark($spark) : null,
        ];
    }

    private function count(string $label, string $icon, int $now, int $before, ?array $spark, string $unit, bool $silver = false): array
    {
        return [
            'label' => $label, 'icon' => $icon, 'value' => $now, 'decimals' => 0, 'unit' => $unit, 'silver' => $silver,
            'delta' => $this->delta($now, $before), 'spark' => $spark ? $this->spark($spark) : null,
        ];
    }

    /** @return array{dir:string, text:string} */
    private function delta(float $now, float $before): array
    {
        if ($before == 0) {
            return $now == 0 ? ['dir' => 'flat', 'text' => 'بدون تغییر'] : ['dir' => 'up', 'text' => 'تازه'];
        }
        $pct = ($now / $before - 1) * 100;

        return [
            'dir' => abs($pct) < 0.05 ? 'flat' : ($pct > 0 ? 'up' : 'down'),
            'text' => R::fa(($pct > 0 ? '+' : ($pct < 0 ? '-' : '')).number_format(abs($pct), abs($pct) >= 10 ? 0 : 1)).'٪',
        ];
    }

    private function points(float $now, float $before): array
    {
        $diff = ($now - $before) * 100;

        return ['dir' => abs($diff) < 0.5 ? 'flat' : ($diff > 0 ? 'up' : 'down'), 'text' => R::fa(($diff > 0 ? '+' : ($diff < 0 ? '-' : '')).number_format(abs($diff))).' واحد'];
    }

    /** A 100×32 sparkline: the line, the area under it and the line's rough length for the draw-in. */
    private function spark(array $values): ?array
    {
        $n = count($values);
        if ($n < 2 || max($values) == 0) {
            return null;
        }
        $max = max($values);
        $pts = [];
        foreach (array_values($values) as $i => $v) {
            $pts[] = [round($i / ($n - 1) * 100, 2), round(30 - ($v / $max) * 27, 2)];
        }
        $line = 'M'.implode(' L', array_map(fn ($p) => "{$p[0]} {$p[1]}", $pts));
        $len = 0;
        for ($i = 1; $i < $n; $i++) {
            $len += hypot($pts[$i][0] - $pts[$i - 1][0], $pts[$i][1] - $pts[$i - 1][1]);
        }

        return ['line' => $line, 'fill' => $line.' L100 32 L0 32 Z', 'len' => (int) ceil($len)];
    }
}
