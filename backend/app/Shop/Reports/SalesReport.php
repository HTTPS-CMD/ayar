<?php

namespace App\Shop\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Sales figures for the admin dashboard. Days are Tehran days; only paid orders count as sales. */
class SalesReport
{
    private const SOLD = ['paid', 'processing', 'ready', 'shipped', 'delivered'];

    public function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $row = DB::table('orders')->whereIn('status', self::SOLD)->whereBetween('paid_at', [$from, $to])
            ->selectRaw('count(*) as orders, coalesce(sum(total), 0) as revenue')->first();

        return ['orders' => (int) $row->orders, 'revenue' => (int) $row->revenue];
    }

    /** Grams sold by metal (silver, gold) between two times. */
    public function grams(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::SOLD)->whereBetween('orders.paid_at', [$from, $to])
            ->selectRaw("case when base_slug like 'gold%' then 'gold' else 'silver' end as metal, sum(weight_grams * quantity) as grams")
            ->groupBy('metal')->pluck('grams', 'metal');

        return ['silver' => (float) ($rows['silver'] ?? 0), 'gold' => (float) ($rows['gold'] ?? 0)];
    }

    /** Share of finished checkouts that were paid. */
    public function paymentSuccessRate(CarbonImmutable $from, CarbonImmutable $to): ?float
    {
        $rows = DB::table('orders')->whereBetween('created_at', [$from, $to])->where('status', '!=', 'pending_payment')
            ->selectRaw('count(*) filter (where paid_at is not null) as paid, count(*) as total')->first();

        return $rows->total ? $rows->paid / $rows->total : null;
    }

    /** Revenue per Tehran day, every day present (zeros included). @return array<string, int> Y-m-d => toman */
    public function daily(int $days, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::now('Asia/Tehran')->startOfDay();
        $from = $today->subDays($days - 1);
        $rows = DB::table('orders')->whereIn('status', self::SOLD)->where('paid_at', '>=', $from)
            ->selectRaw("to_char(paid_at at time zone 'Asia/Tehran', 'YYYY-MM-DD') as day, sum(total) as revenue")
            ->groupBy('day')->pluck('revenue', 'day');

        $out = [];
        for ($d = $from; $d <= $today; $d = $d->addDay()) {
            $out[$d->format('Y-m-d')] = (int) ($rows[$d->format('Y-m-d')] ?? 0);
        }

        return $out;
    }
}
