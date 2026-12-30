@php($fa = fn ($v) => \App\Shop\Reports\DashboardReport::fa($v))
<x-filament-widgets::widget>
    <div class="ay-card" wire:poll.15s style="height:100%">
        <div class="ay-card-head">
            <div>
                <div class="ay-card-title" style="display:flex;align-items:center;gap:.5rem">
                    <span class="ay-dot ay-live" style="color:{{ $updatedAt ? 'var(--ay-up)' : 'var(--ay-down)' }}"></span>
                    قیمت‌های زنده
                </div>
                <div class="ay-card-sub">
                    @if ($updatedAt)
                        آخرین محاسبه {{ \Carbon\Carbon::parse($updatedAt)->locale('fa')->diffForHumans() }} · هر ۱۵ ثانیه تازه می‌شود
                    @else
                        هنوز قیمتی محاسبه نشده. دستور <code>php artisan prices:refresh --force</code> را اجرا کنید.
                    @endif
                </div>
            </div>
            <a href="{{ route('filament.admin.resources.price-overrides.index') }}" wire:navigate class="ay-link">قیمت دستی</a>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,17rem),1fr));gap:.4rem 1.75rem">
            @foreach ($groups as $key => $name)
                @continue(! $quotes->has($key))
                <div>
                    <div class="ay-card-sub" style="font-weight:700;letter-spacing:.04em;margin:.4rem 0 .2rem">{{ $name }}</div>
                    <div class="ay-list">
                        @foreach ($quotes[$key] as $q)
                            <div class="ay-row" style="padding-block:.42rem">
                                <span class="ay-coin {{ str_contains($q['slug'], 'silver') || $q['group'] === 'silver' ? 'ay-silver' : '' }}"></span>
                                <span class="ay-row-main"><span class="ay-row-title" style="font-weight:500">{{ $q['name'] }}</span></span>
                                @if ($q['origin'] === 'manual')
                                    <span class="ay-pill" data-tone="gold">دستی</span>
                                @elseif ($q['stale'])
                                    <span class="ay-pill" data-tone="down">کهنه</span>
                                @elseif ($q['change_pct'] !== null && $q['change_pct'] != 0)
                                    <span class="ay-pill" data-tone="{{ $q['change_pct'] > 0 ? 'up' : 'down' }}"><bdi dir="ltr">{{ $fa(($q['change_pct'] > 0 ? '+' : '-').abs($q['change_pct'])) }}٪</bdi></span>
                                @endif
                                <span class="ay-row-end" dir="ltr">{{ number_format($q['price'], $q['decimals']) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
