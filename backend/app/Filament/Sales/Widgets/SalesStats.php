<?php

namespace App\Filament\Sales\Widgets;

use App\Models\SellRequest;
use App\Shop\Reports\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $r = app(SalesReport::class);
        $now = CarbonImmutable::now('Asia/Tehran');
        $today = $r->totals($now->startOfDay(), $now);
        $last30 = $r->totals($now->subDays(30), $now);
        $prev30 = $r->totals($now->subDays(60), $now->subDays(30));
        $grams = $r->grams($now->subDays(30), $now);
        $rate = $r->paymentSuccessRate($now->subDays(30), $now);
        $daily = array_values($r->daily(30));
        $change = $prev30['revenue'] > 0 ? ($last30['revenue'] / $prev30['revenue'] - 1) * 100 : null;
        $open = SellRequest::whereIn('status', ['new', 'contacted', 'assayed'])->count();

        return [
            Stat::make('فروش امروز', $this->toman($today['revenue']))
                ->description($this->fa($today['orders']).' سفارش پرداخت‌شده'),
            Stat::make('فروش ۳۰ روز اخیر', $this->toman($last30['revenue']))
                ->description($change === null ? 'دورهٔ قبل فروشی نداشت' : sprintf('%s%s٪ نسبت به ۳۰ روز قبل', $change >= 0 ? '+' : '−', $this->fa(number_format(abs($change), 1))))
                ->descriptionIcon($change !== null && $change < 0 ? Heroicon::ArrowTrendingDown : Heroicon::ArrowTrendingUp)
                ->color($change !== null && $change < 0 ? 'danger' : 'success')
                ->chart($daily),
            Stat::make('میانگین هر سفارش', $last30['orders'] ? $this->toman(intdiv($last30['revenue'], $last30['orders'])) : '—')
                ->description($this->fa($last30['orders']).' سفارش در ۳۰ روز'),
            Stat::make('نقرهٔ فروخته‌شده (۳۰ روز)', $this->fa(number_format($grams['silver'] / 1000, 2)).' کیلو')
                ->description('طلا: '.$this->fa(number_format($grams['gold'], 1)).' گرم'),
            Stat::make('پرداخت موفق', $rate === null ? '—' : $this->fa(number_format($rate * 100, 0)).'٪')
                ->description('از سفارش‌هایی که به درگاه رفتند، ۳۰ روز'),
            Stat::make('درخواست‌های فروش باز', $this->fa($open))
                ->description('فروش به عیار، در انتظار پیگیری')
                ->color($open ? 'warning' : 'gray')
                ->url(route('filament.admin.resources.sell-requests.index')),
        ];
    }

    private function toman(int $v): string
    {
        return $this->fa(number_format($v)).' تومان';
    }

    private function fa(string|int $s): string
    {
        return strtr((string) $s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹', '.' => '٫', ',' => '٬']);
    }
}
