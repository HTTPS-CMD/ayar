@php($fa = fn ($v) => \App\Shop\Reports\DashboardReport::fa($v))
<x-filament-widgets::widget>
    <div class="ay-card" style="height:100%">
        <div class="ay-card-head">
            <div>
                <div class="ay-card-title">موجودی کم</div>
                <div class="ay-card-sub">محصولات فعال با موجودی {{ $fa(\App\Shop\Reports\DashboardReport::LOW_STOCK) }} یا کمتر</div>
            </div>
            <a href="{{ route('filament.admin.resources.products.index', ['tableFilters' => ['low_stock' => ['isActive' => true]]]) }}" wire:navigate class="ay-link">مدیریت موجودی</a>
        </div>
        @if ($failed)
            <x-admin.widget-error />
        @elseif (! $rows)
            <x-admin.empty icon="heroicon-o-check-badge" text="موجودی همهٔ محصولات کافی است." />
        @else
            <div class="ay-list">
                @foreach ($rows as $p)
                    <a href="{{ route('filament.admin.resources.products.edit', $p['id']) }}" wire:navigate class="ay-row">
                        <span class="ay-coin {{ $p['metal'] === 'silver' ? 'ay-silver' : '' }}" style="width:.9rem;height:.9rem"></span>
                        <span class="ay-row-main"><span class="ay-row-title">{{ $p['name_fa'] }}</span><span class="ay-row-sub">{{ $metals[$p['metal']] ?? $p['metal'] }}</span></span>
                        <span class="ay-pill" data-tone="{{ $p['stock'] ? 'gold' : 'down' }}">{{ $p['stock'] ? $fa($p['stock']).' عدد' : 'تمام شد' }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
