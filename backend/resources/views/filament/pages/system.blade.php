@php($fa = fn ($v) => \App\Shop\Reports\DashboardReport::fa($v))
<x-filament-panels::page>
    <div wire:poll.30s class="ay-health ay-stagger">
        @foreach ($health as $h)
            <div class="ay-card ay-lift ay-health-item">
                <span class="ay-state" data-state="{{ $h['state'] }}" aria-label="{{ ['ok' => 'سالم', 'warn' => 'هشدار', 'bad' => 'مشکل'][$h['state']] }}"></span>
                <div style="min-width:0">
                    <div class="ay-card-sub" style="font-weight:600">{{ $h['label'] }}</div>
                    <div style="font-weight:700;font-size:1.02rem;margin:.15rem 0">{{ $h['value'] }}</div>
                    <div class="ay-card-sub" style="overflow-wrap:anywhere">{{ $h['note'] }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="ay-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,24rem),1fr))">
        <div class="ay-card">
            <div class="ay-card-head">
                <div>
                    <div class="ay-card-title">پشتیبان‌های دیتابیس</div>
                    <div class="ay-card-sub">هر شب ساعت ۴ خودکار ساخته می‌شود و ۱۴ روز می‌ماند</div>
                </div>
            </div>
            @if (! $backups)
                <x-admin.empty icon="heroicon-o-circle-stack" text="هنوز پشتیبانی ساخته نشده. دکمهٔ «پشتیبان‌گیری الان» را بزنید." />
            @else
                <div class="ay-list">
                    @foreach ($backups as $b)
                        <div class="ay-row">
                            <span class="ay-kpi-icon ay-silver"><x-filament::icon icon="heroicon-o-circle-stack" class="h-4 w-4" /></span>
                            <span class="ay-row-main">
                                <span class="ay-row-title" dir="ltr" style="text-align:end">{{ $b['name'] }}</span>
                                <span class="ay-row-sub">{{ \Carbon\Carbon::createFromTimestamp($b['at'])->locale('fa')->diffForHumans() }} · {{ $m->bytes($b['size']) }}</span>
                            </span>
                            <a class="ay-link" href="{{ route('admin.backup', $b['name']) }}">دانلود</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="ay-card">
            <div class="ay-card-head">
                <div>
                    <div class="ay-card-title">پاک کردن کش چه می‌کند؟</div>
                    <div class="ay-card-sub">برای وقتی که تغییری در سایت دیده نمی‌شود</div>
                </div>
            </div>
            <div class="ay-list" style="font-size:.85rem;line-height:1.9">
                <div class="ay-row">کش برنامه (Redis) خالی می‌شود، ولی قیمت‌های زنده نگه داشته می‌شوند.</div>
                <div class="ay-row">صفحه‌های کامپایل‌شده، مسیرها و تنظیمات ذخیره‌شده پاک و دوباره ساخته می‌شوند.</div>
                <div class="ay-row">کدهای ورود پیامکی استفاده‌نشده باطل می‌شوند.</div>
                <div class="ay-row ay-muted">کش سرورهای آروان را این دکمه پاک نمی‌کند؛ برای آن از پنل آروان استفاده کنید.</div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
