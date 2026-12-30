<x-filament-widgets::widget>
    @if ($failed)
        <div class="ay-card"><x-admin.widget-error /></div>
    @else
        <svg width="0" height="0" style="position:absolute" aria-hidden="true">
            <defs>
                <linearGradient id="ay-spark-grad" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" stop-color="var(--ay-gold)" stop-opacity=".28" />
                    <stop offset="1" stop-color="var(--ay-gold)" stop-opacity="0" />
                </linearGradient>
            </defs>
        </svg>
        <div class="ay-kpis ay-stagger">
            @foreach ($cards as $c)
                @php($tag = isset($c['url']) ? 'a' : 'div')
                <{{ $tag }} @isset($c['url']) href="{{ $c['url'] }}" wire:navigate @endisset class="ay-card ay-kpi ay-lift" style="text-decoration:none">
                    <div class="ay-kpi-head">
                        <span @class(['ay-kpi-icon', 'ay-silver' => $c['silver'] ?? false])>
                            <x-filament::icon :icon="$c['icon']" class="h-4 w-4" />
                        </span>
                        <span>{{ $c['label'] }}</span>
                        @if (($c['tone'] ?? null) && $c['value'])
                            <span class="ay-pill" data-tone="{{ $c['tone'] }}" style="margin-inline-start:auto"><span class="ay-dot ay-live"></span>نیاز به اقدام</span>
                        @endif
                    </div>

                    <div class="ay-kpi-value">
                        @if ($c['value'] === null)
                            <span class="ay-muted">—</span>
                        @else
                            <span x-data="ayCount({{ $c['value'] }}, {{ $c['decimals'] }})" x-text="out">{{ \App\Shop\Reports\DashboardReport::fa(number_format($c['value'], $c['decimals'])) }}</span><span class="ay-kpi-unit">{{ $c['unit'] }}</span>
                        @endif
                    </div>

                    <div class="ay-kpi-foot">
                        <div style="display:flex;flex-direction:column;gap:.3rem;min-width:0">
                            @if ($c['delta'] ?? null)
                                <span class="ay-delta ay-delta-{{ $c['delta']['dir'] }}" title="{{ $compare }}">
                                    @if ($c['delta']['dir'] === 'up') <x-filament::icon icon="heroicon-m-arrow-trending-up" class="h-3.5 w-3.5" />
                                    @elseif ($c['delta']['dir'] === 'down') <x-filament::icon icon="heroicon-m-arrow-trending-down" class="h-3.5 w-3.5" />
                                    @endif
                                    {{ $c['delta']['text'] }}
                                </span>
                            @endif
                            <span class="ay-delta-note">{{ $c['note'] ?? (($c['delta'] ?? null) ? $compare : '') }}</span>
                        </div>
                        @if ($c['spark'] ?? null)
                            <svg viewBox="0 0 100 32" preserveAspectRatio="none" @class(['ay-spark', 'ay-silver' => $c['silver'] ?? false]) style="--ay-len: {{ $c['spark']['len'] + 10 }}" aria-hidden="true">
                                <path class="ay-spark-fill" d="{{ $c['spark']['fill'] }}" />
                                <path class="ay-spark-line" d="{{ $c['spark']['line'] }}" />
                            </svg>
                        @endif
                    </div>
                </{{ $tag }}>
            @endforeach
        </div>
    @endif
</x-filament-widgets::widget>
