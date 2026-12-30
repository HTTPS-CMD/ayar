@php($fa = fn ($v) => \App\Shop\Reports\DashboardReport::fa($v))
<x-filament-widgets::widget>
    <div class="ay-card" style="height:100%">
        <div class="ay-card-head">
            <div>
                <div class="ay-card-title">آخرین سفارش‌ها</div>
                <div class="ay-card-sub">هر ۳۰ ثانیه به‌روز می‌شود</div>
            </div>
            <a href="{{ route('filament.admin.resources.orders.index') }}" wire:navigate class="ay-link">همهٔ سفارش‌ها</a>
        </div>
        @if ($failed)
            <x-admin.widget-error />
        @elseif (! $rows)
            <x-admin.empty icon="heroicon-o-shopping-bag" text="هنوز سفارشی ثبت نشده." />
        @else
            <div class="ay-list">
                @foreach ($rows as $o)
                    <a href="{{ $o['url'] }}" wire:navigate class="ay-row">
                        <span class="ay-avatar">{{ mb_substr($o['recipient_name'] ?: '؟', 0, 1) }}</span>
                        <span class="ay-row-main">
                            <span class="ay-row-title">{{ $o['recipient_name'] }}</span>
                            <span class="ay-row-sub"><bdi dir="ltr">{{ $o['code'] }}</bdi> · {{ \Carbon\Carbon::parse($o['created_at'])->locale('fa')->diffForHumans() }}</span>
                        </span>
                        <span class="ay-pill" data-tone="{{ $o['tone'] }}">{{ $o['status_label'] }}</span>
                        <span class="ay-row-end" style="min-width:8.5rem">{{ $fa(number_format($o['total'])) }} <small class="ay-muted">تومان</small></span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
