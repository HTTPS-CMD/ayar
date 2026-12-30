@php
    $snapshot = \Illuminate\Support\Facades\Cache::get(\App\Pricing\PriceService::SNAPSHOT_KEY);
    $quotes = $snapshot ? app(\App\Pricing\QuotePresenter::class)->present($snapshot) : [];
    $chips = collect(['gold-18' => 'طلای ۱۸', 'silver-999-9' => 'نقره ۹۹۹٫۹', 'xau-usd' => 'اونس طلا'])
        ->filter(fn ($label, $slug) => isset($quotes[$slug]))
        ->map(fn ($label, $slug) => ['label' => $label, 'price' => $quotes[$slug]['price'], 'decimals' => $quotes[$slug]['decimals'], 'pct' => $quotes[$slug]['change_pct']]);
@endphp

<div style="display:flex;align-items:center;gap:.5rem">
    @if ($chips->isNotEmpty())
        <div class="ay-ticker" x-data="ayTicker(@js($chips->keys()->values()))" aria-label="قیمت‌های لحظه‌ای">
            @foreach ($chips as $slug => $c)
                <span class="ay-ticker-chip" title="{{ $c['label'] }}">
                    <span class="ay-coin {{ str_starts_with($slug, 'silver') ? 'ay-silver' : '' }}"></span>
                    <span class="ay-muted">{{ $c['label'] }}</span>
                    <b dir="ltr" x-text="fmt('{{ $slug }}', {{ $c['decimals'] }}) ?? @js(number_format($c['price'], $c['decimals']))">{{ number_format($c['price'], $c['decimals']) }}</b>
                </span>
            @endforeach
        </div>
    @endif

    <button type="button" class="ay-topbar-btn" x-data x-on:click="window.dispatchEvent(new CustomEvent('ay-palette-open'))" aria-label="جست‌وجو و فرمان‌ها (Ctrl+K)">
        <x-filament::icon icon="heroicon-m-magnifying-glass" class="h-4 w-4" />
        <span class="hidden md:inline">جست‌وجو یا فرمان…</span>
        <span class="ay-kbd hidden md:inline" dir="ltr">Ctrl K</span>
    </button>

    <button type="button" class="ay-topbar-btn" style="padding-inline:.6rem" x-data x-on:click="window.ayToggleTheme()"
            x-bind:aria-label="$store.theme === 'dark' ? 'نمای روشن' : 'نمای تیره'" x-bind:title="$store.theme === 'dark' ? 'نمای روشن' : 'نمای تیره'">
        <x-filament::icon icon="heroicon-m-moon" class="h-4 w-4" x-show="$store.theme !== 'dark'" />
        <x-filament::icon icon="heroicon-m-sun" class="h-4 w-4" x-show="$store.theme === 'dark'" x-cloak style="color:var(--ay-gold)" />
    </button>

    <x-filament::dropdown placement="bottom-end" width="xs">
        <x-slot name="trigger">
            <button type="button" class="ay-topbar-btn" aria-label="اقدام سریع" style="padding-inline:.6rem">
                <x-filament::icon icon="heroicon-m-bolt" class="h-4 w-4" style="color:var(--ay-gold)" />
                <span class="hidden lg:inline">اقدام سریع</span>
            </button>
        </x-slot>
        <x-filament::dropdown.list>
            <x-filament::dropdown.list.item icon="heroicon-o-plus" tag="a" :href="route('filament.admin.resources.products.create')">محصول تازه</x-filament::dropdown.list.item>
            <x-filament::dropdown.list.item icon="heroicon-o-pencil-square" tag="a" :href="route('filament.admin.resources.price-overrides.create')">قیمت دستی</x-filament::dropdown.list.item>
            <x-filament::dropdown.list.item icon="heroicon-o-newspaper" tag="a" :href="route('filament.admin.resources.posts.create')">نوشتهٔ تازه در مجله</x-filament::dropdown.list.item>
            <x-filament::dropdown.list.item icon="heroicon-o-shopping-bag" tag="a" :href="route('filament.admin.resources.orders.index', ['tableFilters' => ['status' => ['value' => 'paid']]])">سفارش‌های منتظر رسیدگی</x-filament::dropdown.list.item>
        </x-filament::dropdown.list>
        <x-filament::dropdown.list>
            <x-filament::dropdown.list.item icon="heroicon-o-wrench-screwdriver" tag="a" :href="route('filament.admin.pages.system')">پاک کردن کش و پشتیبان</x-filament::dropdown.list.item>
            <x-filament::dropdown.list.item icon="heroicon-o-arrow-top-right-on-square" tag="a" :href="url('/')" target="_blank">دیدن سایت</x-filament::dropdown.list.item>
        </x-filament::dropdown.list>
    </x-filament::dropdown>
</div>
