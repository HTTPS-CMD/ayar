<x-filament-widgets::widget>
    <x-filament::section wire:poll.15s>
        <x-slot name="heading">قیمت‌های زنده</x-slot>
        <x-slot name="description">
            @if ($updatedAt)
                آخرین محاسبه: {{ \Carbon\Carbon::parse($updatedAt)->format('H:i:s') }}
                ({{ \Carbon\Carbon::parse($updatedAt)->diffForHumans() }})
            @else
                هنوز قیمتی محاسبه نشده. دستور <code>php artisan prices:refresh --force</code> را اجرا کنید.
            @endif
        </x-slot>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1.5rem">
            @foreach ($groups as $key => $name)
                @continue(! $quotes->has($key))
                <div>
                    <div style="font-weight:700;margin-bottom:.5rem">{{ $name }}</div>
                    <table style="width:100%;font-size:.875rem">
                        @foreach ($quotes[$key] as $q)
                            <tr style="border-top:1px solid rgba(127,127,127,.15)">
                                <td style="padding:.35rem 0">{{ $q['name'] }}</td>
                                <td style="padding:.35rem 0;text-align:left;direction:ltr;font-variant-numeric:tabular-nums;font-weight:600">
                                    {{ number_format($q['price'], $q['decimals']) }}
                                </td>
                                <td style="padding:.35rem .5rem;text-align:left;white-space:nowrap">
                                    @if ($q['origin'] === 'manual')
                                        <x-filament::badge color="warning" size="sm">دستی</x-filament::badge>
                                    @elseif ($q['stale'])
                                        <x-filament::badge color="danger" size="sm">کهنه</x-filament::badge>
                                    @elseif ($q['origin'] === 'formula')
                                        <x-filament::badge color="gray" size="sm">فرمول</x-filament::badge>
                                    @else
                                        <x-filament::badge color="success" size="sm">منبع</x-filament::badge>
                                    @endif
                                    @if ($q['bubble_pct'] !== null)
                                        <span style="opacity:.6">حباب <bdi dir="ltr">{{ $q['bubble_pct'] > 0 ? '+' : '' }}{{ $q['bubble_pct'] }}%</bdi></span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
