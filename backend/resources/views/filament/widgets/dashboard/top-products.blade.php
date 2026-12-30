@php($fa = fn ($v) => \App\Shop\Reports\DashboardReport::fa($v))
<x-filament-widgets::widget>
    <div class="ay-card" style="height:100%">
        <div class="ay-card-head">
            <div>
                <div class="ay-card-title">پرفروش‌ترین محصولات</div>
                <div class="ay-card-sub">بر اساس مبلغ فروش در این بازه</div>
            </div>
            <a href="{{ route('filament.admin.pages.sales-report') }}" wire:navigate class="ay-link">گزارش کامل</a>
        </div>
        @if ($failed)
            <x-admin.widget-error />
        @elseif (! $rows)
            <x-admin.empty icon="heroicon-o-cube" text="در این بازه محصولی فروخته نشده." />
        @else
            <div class="ay-list">
                @foreach ($rows as $i => $p)
                    <div class="ay-row" style="flex-direction:column;align-items:stretch;gap:.4rem">
                        <div style="display:flex;align-items:center;gap:.6rem">
                            <span @class(['ay-avatar', 'ay-silver' => $p['metal'] === 'silver']) style="width:1.7rem;height:1.7rem;font-size:.75rem">{{ $fa($i + 1) }}</span>
                            <span class="ay-row-main"><span class="ay-row-title">{{ $p['name'] }}</span><span class="ay-row-sub">{{ $fa($p['qty']) }} عدد</span></span>
                            <span class="ay-row-end">{{ $fa(number_format($p['revenue'])) }} <small class="ay-muted">تومان</small></span>
                        </div>
                        <div class="ay-split" style="height:.35rem"><span style="width:{{ round($p['revenue'] / $max * 100, 1) }}%;background:{{ $p['metal'] === 'gold' ? 'linear-gradient(90deg,var(--ay-gold-hi),var(--ay-gold))' : 'linear-gradient(90deg,var(--ay-silver-hi),var(--ay-silver))' }}"></span></div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
