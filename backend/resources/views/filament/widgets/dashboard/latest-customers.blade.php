@php($fa = fn ($v) => \App\Shop\Reports\DashboardReport::fa($v))
<x-filament-widgets::widget>
    <div class="ay-card" style="height:100%">
        <div class="ay-card-head">
            <div>
                <div class="ay-card-title">مشتری‌های تازه</div>
                <div class="ay-card-sub">آخرین کسانی که با موبایل وارد شدند</div>
            </div>
            <a href="{{ route('filament.admin.resources.customers.index') }}" wire:navigate class="ay-link">همه</a>
        </div>
        @if ($failed)
            <x-admin.widget-error />
        @elseif (! $rows)
            <x-admin.empty icon="heroicon-o-users" text="هنوز مشتری‌ای ثبت‌نام نکرده." />
        @else
            <div class="ay-list">
                @foreach ($rows as $u)
                    <a href="{{ route('filament.admin.resources.customers.edit', $u['id']) }}" wire:navigate class="ay-row">
                        <span class="ay-avatar ay-silver">{{ mb_substr($u['name'] ?: '؟', 0, 1) }}</span>
                        <span class="ay-row-main">
                            <span class="ay-row-title">{{ $u['name'] ?: 'بدون نام' }}</span>
                            <span class="ay-row-sub"><bdi dir="ltr">{{ $u['mobile'] ?? '—' }}</bdi> · {{ \Carbon\Carbon::parse($u['created_at'])->locale('fa')->diffForHumans() }}</span>
                        </span>
                        @if ($u['paid_orders'])
                            <span class="ay-pill" data-tone="up">{{ $fa($u['paid_orders']) }} خرید</span>
                        @else
                            <span class="ay-pill">بدون خرید</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
