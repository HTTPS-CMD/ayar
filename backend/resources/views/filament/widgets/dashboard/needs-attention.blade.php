<x-filament-widgets::widget>
    <div class="ay-card" style="height:100%">
        <div class="ay-card-head">
            <div>
                <div class="ay-card-title">کارهای امروز</div>
                <div class="ay-card-sub">آنچه همین حالا منتظر تیم است</div>
            </div>
            @unless ($failed)
                <span class="ay-pill" data-tone="{{ $open ? 'gold' : 'up' }}">{{ $open ? \App\Shop\Reports\DashboardReport::fa($open).' مورد' : 'همه‌چیز مرتب است' }}</span>
            @endunless
        </div>
        @if ($failed)
            <x-admin.widget-error />
        @else
            <div class="ay-list">
                @foreach ($tasks as $t)
                    <a href="{{ $t['url'] }}" wire:navigate class="ay-row" @style(['opacity:.55' => ! $t['n']])>
                        <span class="ay-kpi-icon" @style(['background:var(--ay-line);color:var(--ay-muted);box-shadow:none' => ! $t['n']])><x-filament::icon :icon="$t['icon']" class="h-4 w-4" /></span>
                        <span class="ay-row-main"><span class="ay-row-title" style="font-weight:500">{{ $t['label'] }}</span></span>
                        <span class="ay-pill" data-tone="{{ $t['n'] ? $t['tone'] : '' }}" style="min-width:2rem;justify-content:center">{{ \App\Shop\Reports\DashboardReport::fa($t['n']) }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
