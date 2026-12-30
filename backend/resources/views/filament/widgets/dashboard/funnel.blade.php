@php($fa = fn ($v) => \App\Shop\Reports\DashboardReport::fa($v))
<x-filament-widgets::widget>
    <div class="ay-card" style="height:100%">
        <div class="ay-card-head">
            <div>
                <div class="ay-card-title">مسیر خرید</div>
                <div class="ay-card-sub">از ثبت سفارش تا تحویل، سفارش‌های این بازه</div>
            </div>
            @if (! $failed && $rate !== null)
                <span class="ay-pill" data-tone="gold">تبدیل {{ $fa(round($rate * 100)) }}٪</span>
            @endif
        </div>
        @if ($failed)
            <x-admin.widget-error />
        @elseif (! $steps[0]['n'])
            <x-admin.empty icon="heroicon-o-funnel" text="در این بازه سفارشی ثبت نشده." />
        @else
            <div class="ay-funnel">
                @foreach ($steps as $i => $s)
                    <div class="ay-funnel-step">
                        <span>{{ $s['label'] }}</span>
                        <div class="ay-funnel-bar"><div class="ay-funnel-fill" style="width:{{ max(round($s['n'] / $top * 100, 1), $s['n'] ? 4 : 0) }}%;animation-delay:{{ $i * 90 }}ms;opacity:{{ 1 - $i * .14 }}"></div></div>
                        <b class="ay-num">{{ $fa($s['n']) }}</b>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
