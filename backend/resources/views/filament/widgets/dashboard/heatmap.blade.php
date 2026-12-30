@php($fa = fn ($v) => \App\Shop\Reports\DashboardReport::fa($v))
<x-filament-widgets::widget>
    <div class="ay-card" style="height:100%">
        <div class="ay-card-head">
            <div>
                <div class="ay-card-title">ساعت‌های شلوغ خرید</div>
                <div class="ay-card-sub">تعداد سفارش در هر روز هفته و ساعت، به وقت تهران</div>
            </div>
        </div>
        @if ($failed)
            <x-admin.widget-error />
        @elseif (! $max)
            <x-admin.empty icon="heroicon-o-calendar-days" text="در این بازه سفارشی برای نمایش نیست." />
        @else
            <div style="overflow-x:auto">
                <div class="ay-heat" style="min-width:34rem" dir="rtl">
                    <span></span>
                    @for ($h = 0; $h < 24; $h++)
                        <span style="text-align:center">{{ $h % 3 === 0 ? $fa($h) : '' }}</span>
                    @endfor
                    @foreach ($grid as $d => $row)
                        <span class="ay-heat-label">{{ $days[$d] }}</span>
                        @foreach ($row as $h => $n)
                            <span class="ay-heat-cell" style="--v: {{ $n ? round(.18 + .82 * $n / $max, 2) : 0 }}" title="{{ $days[$d] }} ساعت {{ $fa($h) }}: {{ $fa($n) }} سفارش"></span>
                        @endforeach
                    @endforeach
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:.4rem;justify-content:flex-end;margin-top:.8rem;font-size:.7rem" class="ay-muted">
                کم
                @foreach ([0, .25, .5, .75, 1] as $v)
                    <span class="ay-heat-cell" style="--v: {{ $v }};width:.8rem"></span>
                @endforeach
                زیاد
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
