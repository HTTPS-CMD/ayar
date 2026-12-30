<?php

namespace App\Shop\Reports;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use IntlDateFormatter;

/**
 * Everything the admin dashboard shows, from the real orders, items, payments and users.
 * One instance holds the dashboard filters: a period (and the period before it), a metal and an order status.
 */
class DashboardReport
{
    public const SOLD = ['paid', 'processing', 'ready', 'shipped', 'delivered'];

    public const LOW_STOCK = 3;

    public const RANGES = ['today' => 'امروز', '7' => '۷ روز', '30' => '۳۰ روز', '90' => '۹۰ روز', '365' => 'یک سال', 'custom' => 'بازهٔ دلخواه'];

    private const TZ = 'Asia/Tehran';

    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    public readonly CarbonImmutable $prevFrom;

    public readonly CarbonImmutable $prevTo;

    /** hour, day or week */
    public readonly string $bucket;

    public readonly ?string $metal;

    /** Order statuses counted as "the orders" of the period. */
    public readonly array $statuses;

    /** Which timestamp places an order in the period: paid_at for sold orders, created_at otherwise. */
    public readonly string $basis;

    public function __construct(array $filters = [], ?CarbonImmutable $now = null)
    {
        $now ??= CarbonImmutable::now(self::TZ);
        $range = $filters['range'] ?? '30';

        if ($range === 'custom' && ! empty($filters['from'])) {
            $from = CarbonImmutable::parse($filters['from'], self::TZ)->startOfDay();
            $to = ! empty($filters['to']) ? CarbonImmutable::parse($filters['to'], self::TZ)->endOfDay() : $now;
            if ($to < $from) {
                [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
            }
        } elseif ($range === 'today') {
            [$from, $to] = [$now->startOfDay(), $now];
        } else {
            $days = in_array($range, ['7', '30', '90', '365'], true) ? (int) $range : 30;
            [$from, $to] = [$now->startOfDay()->subDays($days - 1), $now];
        }

        $this->from = $from;
        $this->to = $to;
        $length = $from->diffInSeconds($to);
        $this->prevTo = $from->subSecond();
        $this->prevFrom = $from->subSeconds((int) $length + 1);

        $days = $from->diffInDays($to);
        $this->bucket = $days < 1.5 ? 'hour' : ($days <= 120 ? 'day' : 'week');

        $this->metal = in_array($filters['metal'] ?? null, ['silver', 'gold'], true) ? $filters['metal'] : null;

        $status = $filters['status'] ?? 'sold';
        $this->statuses = match (true) {
            $status === 'all' => array_keys(Order::STATUSES),
            isset(Order::STATUSES[$status]) => [$status],
            default => self::SOLD,
        };
        $this->basis = array_diff($this->statuses, self::SOLD) ? 'created_at' : 'paid_at';
    }

    // ---------------------------------------------------------------- headline numbers

    /** @return array{orders:int, revenue:int, silver_g:float, gold_g:float, customers:int, aov:?int, success:?float} */
    public function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = (int) $this->orders($from, $to)->count();
        $revenue = $this->revenue($from, $to);

        $grams = $this->items($from, $to)
            ->selectRaw("case when oi.base_slug like 'gold%' then 'gold' else 'silver' end as m, sum(oi.weight_grams * oi.quantity) as g")
            ->groupBy('m')->pluck('g', 'm');

        $customers = DB::table('users')->where('is_admin', false)->whereBetween('created_at', [$from, $to])->count();

        $attempted = $this->metalScope(DB::table('orders as o'))->whereBetween('o.created_at', [$from, $to])
            ->where('o.status', '!=', 'pending_payment')
            ->selectRaw('count(*) filter (where o.paid_at is not null) as paid, count(*) as total')->first();

        return [
            'orders' => $orders,
            'revenue' => $revenue,
            'silver_g' => (float) ($grams['silver'] ?? 0),
            'gold_g' => (float) ($grams['gold'] ?? 0),
            'customers' => $customers,
            'aov' => $orders ? intdiv($revenue, $orders) : null,
            'success' => $attempted->total ? $attempted->paid / $attempted->total : null,
        ];
    }

    public function current(): array
    {
        return $this->totals($this->from, $this->to);
    }

    public function previous(): array
    {
        return $this->totals($this->prevFrom, $this->prevTo);
    }

    /** Orders paid and waiting for the team, plus payments a person has to look at. Not tied to the period. */
    public function needsAttention(): array
    {
        return [
            'to_process' => DB::table('orders')->where('status', 'paid')->count(),
            'in_progress' => DB::table('orders')->whereIn('status', ['processing', 'ready'])->count(),
            'payment_review' => DB::table('payments')->where('status', 'review')->count(),
            'sell_requests' => DB::table('sell_requests')->where('status', 'new')->count(),
            'low_stock' => DB::table('products')->where('is_active', true)->where('stock', '<=', self::LOW_STOCK)->count(),
            'manual_prices' => DB::table('price_overrides')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count(),
            'stale_sources' => DB::table('price_sources')->where('is_enabled', true)->where('failures', '>', 0)->count(),
        ];
    }

    // ---------------------------------------------------------------- series

    /** Per bucket: label, revenue, orders, silver and gold revenue. Every bucket present. */
    public function series(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $from ??= $this->from;
        $to ??= $this->to;
        $key = $this->bucketSql("o.{$this->basis}");

        $orders = $this->orders($from, $to)->selectRaw("{$key} as k, count(*) as n")->groupBy('k')->pluck('n', 'k');
        $byMetal = $this->items($from, $to)
            ->selectRaw("{$key} as k, case when oi.base_slug like 'gold%' then 'gold' else 'silver' end as m, sum(oi.line_total) as r")
            ->groupBy('k', 'm')->get();

        $metalRev = [];
        foreach ($byMetal as $row) {
            $metalRev[$row->k][$row->m] = (int) $row->r;
        }
        $orderRev = $this->metal ? null : $this->orders($from, $to)->selectRaw("{$key} as k, sum(o.total) as r")->groupBy('k')->pluck('r', 'k');

        $out = [];
        foreach ($this->buckets($from, $to) as $k => $label) {
            $silver = $metalRev[$k]['silver'] ?? 0;
            $gold = $metalRev[$k]['gold'] ?? 0;
            $out[] = [
                'key' => $k,
                'label' => $label,
                'orders' => (int) ($orders[$k] ?? 0),
                'revenue' => $orderRev ? (int) ($orderRev[$k] ?? 0) : $silver + $gold,
                'silver' => $silver,
                'gold' => $gold,
            ];
        }

        return $out;
    }

    /** @return array<string, string> bucket key => Persian label */
    public function buckets(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $fmt = fn (string $pattern) => new IntlDateFormatter('fa_IR@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, self::TZ, IntlDateFormatter::TRADITIONAL, $pattern);
        $out = [];

        if ($this->bucket === 'hour') {
            $f = $fmt('HH:00');
            for ($t = $from->startOfHour(); $t <= $to; $t = $t->addHour()) {
                $out[$t->format('Y-m-d H')] = $f->format($t);
            }
        } elseif ($this->bucket === 'day') {
            $f = $fmt('d MMM');
            for ($t = $from->startOfDay(); $t <= $to; $t = $t->addDay()) {
                $out[$t->format('Y-m-d')] = $f->format($t);
            }
        } else {
            $f = $fmt('d MMM');
            // Weeks start on Saturday, as the Iranian week does.
            $start = $from->startOfDay()->subDays(($from->dayOfWeek + 1) % 7);
            for ($t = $start; $t <= $to; $t = $t->addWeek()) {
                $out[$t->format('Y-m-d')] = $f->format($t);
            }
        }

        return $out;
    }

    // ---------------------------------------------------------------- breakdowns

    /** Orders placed in the period by status (the status filter does not apply). */
    public function statusBreakdown(): array
    {
        return $this->metalScope(DB::table('orders as o'))->whereBetween('o.created_at', [$this->from, $this->to])
            ->selectRaw('o.status, count(*) as n')->groupBy('o.status')->orderByDesc('n')->pluck('n', 'status')
            ->map(fn ($n) => (int) $n)->all();
    }

    /** Payment attempts in the period by outcome. */
    public function paymentBreakdown(): array
    {
        return DB::table('payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')
            ->tap(fn ($q) => $this->metalScope($q))
            ->whereBetween('p.created_at', [$this->from, $this->to])
            ->selectRaw('p.status, count(*) as n')->groupBy('p.status')->orderByDesc('n')->pluck('n', 'status')
            ->map(fn ($n) => (int) $n)->all();
    }

    /** Revenue by kind of make (cast, minted, shot) and metal. */
    public function byMake(): array
    {
        return $this->items($this->from, $this->to)
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->selectRaw("coalesce(p.make, 'other') as make, case when oi.base_slug like 'gold%' then 'gold' else 'silver' end as m, sum(oi.line_total) as r, sum(oi.quantity) as q")
            ->groupBy('make', 'm')->get()
            ->map(fn ($r) => ['make' => $r->make, 'metal' => $r->m, 'revenue' => (int) $r->r, 'qty' => (int) $r->q])->all();
    }

    public function topProducts(int $limit = 6): array
    {
        return $this->items($this->from, $this->to)
            ->selectRaw("oi.name_fa, max(oi.product_id) as product_id, case when max(oi.base_slug) like 'gold%' then 'gold' else 'silver' end as m, sum(oi.quantity) as q, sum(oi.line_total) as r")
            ->groupBy('oi.name_fa')->orderByDesc('r')->limit($limit)->get()
            ->map(fn ($r) => ['name' => $r->name_fa, 'product_id' => $r->product_id, 'metal' => $r->m, 'qty' => (int) $r->q, 'revenue' => (int) $r->r])->all();
    }

    /** From a placed order to a delivered one. */
    public function funnel(): array
    {
        $row = $this->metalScope(DB::table('orders as o'))->whereBetween('o.created_at', [$this->from, $this->to])
            ->selectRaw("count(*) as placed,
                count(*) filter (where exists (select 1 from payments p where p.order_id = o.id)) as to_gateway,
                count(*) filter (where o.paid_at is not null) as paid,
                count(*) filter (where o.status = 'delivered') as delivered")->first();

        return ['placed' => (int) $row->placed, 'to_gateway' => (int) $row->to_gateway, 'paid' => (int) $row->paid, 'delivered' => (int) $row->delivered];
    }

    /** Paid orders by weekday (0 = Saturday) and Tehran hour. @return array<int, array<int, int>> */
    public function heatmap(): array
    {
        $rows = $this->orders($this->from, $this->to)
            ->selectRaw("extract(dow from o.{$this->basis} at time zone 'Asia/Tehran')::int as d, extract(hour from o.{$this->basis} at time zone 'Asia/Tehran')::int as h, count(*) as n")
            ->groupBy('d', 'h')->get();

        $grid = array_fill(0, 7, array_fill(0, 24, 0));
        foreach ($rows as $r) {
            $grid[($r->d + 1) % 7][$r->h] = (int) $r->n;   // Postgres: Sunday = 0; here Saturday = 0
        }

        return $grid;
    }

    public function recentOrders(int $limit = 6): array
    {
        return $this->metalScope(DB::table('orders as o'))->orderByDesc('o.id')->limit($limit)
            ->get(['o.code', 'o.status', 'o.total', 'o.recipient_name', 'o.created_at'])
            ->map(fn ($o) => (array) $o)->all();
    }

    public function latestCustomers(int $limit = 6): array
    {
        return DB::table('users as u')->where('u.is_admin', false)->orderByDesc('u.id')->limit($limit)
            ->selectRaw('u.id, u.name, u.mobile, u.created_at, (select count(*) from orders o where o.user_id = u.id and o.paid_at is not null) as paid_orders')
            ->get()->map(fn ($u) => (array) $u)->all();
    }

    public function lowStock(int $limit = 6): array
    {
        return DB::table('products')->where('is_active', true)->where('stock', '<=', self::LOW_STOCK)
            ->orderBy('stock')->orderBy('sort')->limit($limit)
            ->get(['id', 'name_fa', 'metal', 'stock'])->map(fn ($p) => (array) $p)->all();
    }

    // ---------------------------------------------------------------- building blocks

    private function orders(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return $this->metalScope(DB::table('orders as o'))
            ->whereIn('o.status', $this->statuses)
            ->whereBetween("o.{$this->basis}", [$from, $to]);
    }

    private function items(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        $q = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereIn('o.status', $this->statuses)
            ->whereBetween("o.{$this->basis}", [$from, $to]);

        if ($this->metal) {
            $q->where('oi.base_slug', $this->metal === 'gold' ? 'like' : 'not like', 'gold%');
        }

        return $q;
    }

    private function revenue(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return $this->metal
            ? (int) $this->items($from, $to)->sum('oi.line_total')
            : (int) $this->orders($from, $to)->sum('o.total');
    }

    /** With a metal chosen, only orders holding at least one item of that metal. */
    private function metalScope(Builder $q): Builder
    {
        if ($this->metal) {
            $q->whereExists(fn ($s) => $s->selectRaw('1')->from('order_items as mi')->whereColumn('mi.order_id', 'o.id')
                ->where('mi.base_slug', $this->metal === 'gold' ? 'like' : 'not like', 'gold%'));
        }

        return $q;
    }

    private function bucketSql(string $column): string
    {
        $local = "({$column} at time zone 'Asia/Tehran')";

        return match ($this->bucket) {
            'hour' => "to_char({$local}, 'YYYY-MM-DD HH24')",
            'day' => "to_char({$local}, 'YYYY-MM-DD')",
            // Saturday-based weeks: shift so Saturday lands on date_trunc's Monday.
            default => "to_char(date_trunc('week', {$local} + interval '2 day') - interval '2 day', 'YYYY-MM-DD')",
        };
    }

    // ---------------------------------------------------------------- formatting

    public static function fa(string|int|float $s): string
    {
        return strtr((string) $s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹', '.' => '٫', ',' => '٬', '-' => '−']);
    }

    public function periodLabel(): string
    {
        $f = new IntlDateFormatter('fa_IR@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, self::TZ, IntlDateFormatter::TRADITIONAL, 'd MMMM y');

        return $this->bucket === 'hour' ? 'امروز، '.$f->format($this->from) : $f->format($this->from).' تا '.$f->format($this->to);
    }
}
