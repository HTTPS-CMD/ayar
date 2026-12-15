@php
    $n = fn ($v) => number_format((float) $v);
    $jalali = fn ($d) => (new IntlDateFormatter('fa_IR@calendar=persian', IntlDateFormatter::MEDIUM, IntlDateFormatter::SHORT, 'Asia/Tehran', IntlDateFormatter::TRADITIONAL))->format($d);
    $p = $order->latestPayment;
@endphp
<style>
    body { font-family: vazirmatn; font-size: 10pt; color: #1C1A17; }
    h1 { font-size: 15pt; margin: 0; }
    .muted { color: #6E675B; }
    .head td { vertical-align: top; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 10pt; }
    table.items th { background: #1C1A17; color: #F5CF74; padding: 6pt; font-weight: bold; font-size: 9pt; }
    table.items td { border-bottom: 0.5pt solid #E9E3D7; padding: 6pt; font-size: 9pt; }
    .num { direction: ltr; text-align: left; }
    .box { border: 0.5pt solid #E9E3D7; padding: 8pt; margin-top: 10pt; }
    .total { background: #FBF3E2; font-weight: bold; font-size: 11pt; }
</style>

<table class="head" width="100%" dir="rtl">
    <tr>
        <td width="60%">
            <h1>فاکتور فروش</h1>
            <div class="muted">شرکت زر سیم عیار دماوند، سهامی خاص — ayarshemsh.ir</div>
            <div class="muted">اصفهان، خیابان حکیم، بازار بزرگ حکیم، ورودی اول، طبقهٔ اول، واحد ۳۱۴</div>
            <div class="muted">تلفن: ۰۹۱۲۰۷۶۰۸۵۷</div>
        </td>
        <td width="40%" style="text-align: left" dir="rtl">
            <div>شمارهٔ سفارش: <b>{{ $order->code }}</b></div>
            <div>تاریخ پرداخت: {{ $jalali($order->paid_at) }}</div>
            @if ($p?->reference_id)<div>کد پیگیری پرداخت: {{ $p->reference_id }}</div>@endif
        </td>
    </tr>
</table>

<div class="box" dir="rtl">
    <b>خریدار:</b> {{ $order->recipient_name }} &nbsp;·&nbsp; کد ملی: {{ $order->national_code }} &nbsp;·&nbsp; موبایل: {{ $order->recipient_mobile }}<br>
    <b>تحویل:</b> {{ \App\Models\Order::DELIVERY[$order->delivery_method] ?? $order->delivery_method }}
    @if ($order->address) — {{ $order->address }} @if ($order->postal_code)، کد پستی {{ $order->postal_code }}@endif @endif
</div>

<table class="items" dir="rtl">
    <thead>
        <tr>
            <th>#</th><th>شرح کالا</th><th>وزن به گرم</th><th>عیار</th><th>نرخ هر گرم به تومان</th><th>اجرت</th><th>تعداد</th><th>قیمت واحد به تومان</th><th>جمع به تومان</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $item->name_fa }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($item->weight_grams, 3), '0'), '.') }}</td>
                <td class="num">{{ $item->purity }}</td>
                <td class="num">{{ $n($item->base_rate) }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($item->wage_pct * 100, 2), '0'), '.') }}%</td>
                <td class="num">{{ $item->quantity }}</td>
                <td class="num">{{ $n($item->unit_price) }}</td>
                <td class="num">{{ $n($item->line_total) }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td colspan="8">مبلغ کل پرداخت‌شده به تومان</td>
            <td class="num">{{ $n($order->total) }}</td>
        </tr>
    </tbody>
</table>

<p class="muted" style="margin-top: 12pt; font-size: 8.5pt">
    قیمت هر قلم = وزن × نرخ هر گرم همان عیار در لحظهٔ خرید × (۱ + اجرت) + هزینهٔ ثابت بسته‌بندی، گرد شده به هزار تومان.
    نرخ مرجع در لحظهٔ خرید برای هر قلم در سامانهٔ عیار ثبت شده است.
</p>
