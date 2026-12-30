<?php

namespace App\Filament\Widgets\Dashboard;

use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** Chart.js settings shared by the dashboard charts: the panel's fonts, gold and silver, Persian numbers. */
trait ThemedChart
{
    use HasSkeleton;
    use InteractsWithPageFilters;

    public const GOLD = '#C29330';

    public const GOLD_HI = '#E2BD62';

    public const SILVER = '#9AA4AF';

    public const SILVER_DEEP = '#6F7B88';

    public const STATUS_COLORS = [
        'pending_payment' => '#B9AE9C', 'paid' => '#E2BD62', 'processing' => '#4A7FC1', 'ready' => '#7FA6D9',
        'shipped' => '#5C9BD1', 'delivered' => '#2F9A69', 'cancelled' => '#8C7F6E', 'failed' => '#CC4B3C',
    ];

    protected function emptyDescription(bool $empty, ?string $otherwise = null): ?string
    {
        return $empty ? 'در این بازه داده‌ای برای نمایش نیست؛ بازه یا فیلترها را تغییر دهید.' : $otherwise;
    }

    /** $money: values are toman and the axis reads in millions. */
    protected function themedOptions(string $extra = '', bool $money = true, bool $legend = true, bool $axes = true): RawJs
    {
        $fmt = $money
            ? "(v) => new Intl.NumberFormat('fa-IR', {maximumFractionDigits: 1}).format(v / 1e6) + ' م'"
            : "(v) => new Intl.NumberFormat('fa-IR').format(v)";
        $tooltip = $money
            ? "(c) => ' ' + c.dataset.label + ': ' + new Intl.NumberFormat('fa-IR').format(c.parsed.y ?? c.parsed) + ' تومان'"
            : "(c) => ' ' + (c.dataset.label ?? c.label) + ': ' + new Intl.NumberFormat('fa-IR').format(c.parsed.y ?? c.parsed)";
        $scales = $axes ? "scales: {
                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 14 } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(160,130,70,.12)' }, ticks: { callback: {$fmt}, maxTicksLimit: 5 } },
            }," : '';

        return RawJs::make(<<<JS
            {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                animation: { duration: 700, easing: 'easeOutQuart' },
                font: { family: 'Vazirmatn' },
                plugins: {
                    legend: { display: {$this->bool($legend)}, position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 16, font: { family: 'Vazirmatn' } } },
                    tooltip: { rtl: true, textDirection: 'rtl', padding: 10, cornerRadius: 10, titleFont: { family: 'Vazirmatn' }, bodyFont: { family: 'Vazirmatn' }, callbacks: { label: {$tooltip} } },
                },
                {$scales}
                {$extra}
            }
        JS);
    }

    private function bool(bool $b): string
    {
        return $b ? 'true' : 'false';
    }
}
