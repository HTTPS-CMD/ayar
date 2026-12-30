@php
    $pages = [];
    foreach (filament()->getNavigation() as $group) {
        foreach ($group->getItems() as $item) {
            $pages[] = ['label' => $item->getLabel(), 'group' => $group->getLabel() ?? 'اصلی', 'url' => $item->getUrl()];
        }
    }
    $actions = [
        ['label' => 'محصول تازه', 'hint' => 'کاتالوگ', 'url' => route('filament.admin.resources.products.create')],
        ['label' => 'قیمت دستی تازه', 'hint' => 'قیمت‌گذاری', 'url' => route('filament.admin.resources.price-overrides.create')],
        ['label' => 'نوشتهٔ تازه در مجله', 'hint' => 'محتوا', 'url' => route('filament.admin.resources.posts.create')],
        ['label' => 'سفارش‌های منتظر رسیدگی', 'hint' => 'فروش', 'url' => route('filament.admin.resources.orders.index', ['tableFilters' => ['status' => ['value' => 'paid']]])],
        ['label' => 'پاک کردن کش سایت', 'hint' => 'سیستم', 'url' => route('filament.admin.pages.system')],
        ['label' => 'تغییر حالت روشن و تیره', 'hint' => 'نما', 'run' => 'theme'],
    ];
@endphp

<script data-navigate-once>
    /** Filament stores the choice and applies the class itself when it hears theme-changed. */
    window.ayToggleTheme = () => window.dispatchEvent(new CustomEvent('theme-changed', {
        detail: document.documentElement.classList.contains('dark') ? 'light' : 'dark',
    }));

    window.ayFa = (n, d = 0) => new Intl.NumberFormat('fa-IR', { minimumFractionDigits: d, maximumFractionDigits: d }).format(n);

    /** Counts a KPI up from zero once, unless the reader asked for less motion. */
    window.ayCount = (target, decimals = 0) => ({
        out: window.ayFa(target, decimals),
        init() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || ! target) return;
            const start = performance.now(), dur = 900;
            const tick = (now) => {
                const p = Math.min(1, (now - start) / dur), e = 1 - Math.pow(1 - p, 3);
                this.out = window.ayFa(target * e, decimals);
                if (p < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        },
    });

    /** Topbar prices, refreshed from the public price API every 30 seconds. */
    window.ayTicker = (slugs) => ({
        q: {},
        init() {
            const load = () => fetch('/api/v1/prices', { headers: { Accept: 'application/json' } })
                .then((r) => r.ok ? r.json() : null).then((j) => { if (j) this.q = j.quotes ?? {}; }).catch(() => {});
            this.timer = setInterval(load, 30000);
        },
        destroy() { clearInterval(this.timer); },
        fmt(slug, d) {
            const p = this.q[slug]?.price;
            return p == null ? null : new Intl.NumberFormat('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }).format(p);
        },
    });

    window.ayPalette = (pages, actions, searchUrl) => ({
        open: false, q: '', active: 0, remote: [], loading: false, timer: null,
        get items() {
            const q = this.q.trim().toLowerCase();
            const match = (s) => ! q || s.toLowerCase().includes(q);
            const out = [];
            actions.filter((a) => match(a.label + ' ' + a.hint)).forEach((a) => out.push({ ...a, section: 'اقدام‌ها' }));
            pages.filter((p) => match(p.label + ' ' + p.group)).forEach((p) => out.push({ ...p, hint: p.group, section: 'صفحه‌ها' }));
            this.remote.forEach((r) => out.push({ ...r, section: r.group }));
            return out;
        },
        show() { this.open = true; this.q = ''; this.remote = []; this.active = 0; this.$nextTick(() => this.$refs.input?.focus()); },
        hide() { this.open = false; },
        search() {
            this.active = 0;
            clearTimeout(this.timer);
            if (this.q.trim().length < 2) { this.remote = []; return; }
            this.loading = true;
            this.timer = setTimeout(() => fetch(searchUrl + '?q=' + encodeURIComponent(this.q.trim()), { headers: { Accept: 'application/json' } })
                .then((r) => r.ok ? r.json() : { results: [] }).then((j) => { this.remote = j.results ?? []; })
                .catch(() => { this.remote = []; }).finally(() => { this.loading = false; }), 220);
        },
        move(step) {
            const n = this.items.length;
            if (! n) return;
            this.active = (this.active + step + n) % n;
            this.$nextTick(() => this.$root.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' }));
        },
        go(item) {
            if (! item) return;
            this.hide();
            if (item.run === 'theme') {
                window.ayToggleTheme();
                return;
            }
            window.Livewire?.navigate ? window.Livewire.navigate(item.url) : (window.location.href = item.url);
        },
    });
</script>

<div
    x-data="ayPalette(@js($pages), @js($actions), @js(route('admin.palette')))"
    x-on:ay-palette-open.window="show()"
    x-on:keydown.window.prevent.ctrl.k="open ? hide() : show()"
    x-on:keydown.window.prevent.meta.k="open ? hide() : show()"
    x-on:keydown.escape.window="hide()"
>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="ay-palette-backdrop" x-on:click.self="hide()"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="ay-palette" role="dialog" aria-modal="true" aria-label="جست‌وجو و فرمان‌ها"
                 x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 -translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0">
                <label class="ay-palette-input">
                    <x-filament::icon icon="heroicon-m-magnifying-glass" class="h-5 w-5" style="color:var(--ay-gold)" />
                    <input x-ref="input" x-model="q" x-on:input="search()" type="text" autocomplete="off" aria-label="جست‌وجو"
                           placeholder="سفارش، محصول، مشتری یا یک صفحه را بنویسید…"
                           x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)" x-on:keydown.enter.prevent="go(items[active])" />
                    <span class="ay-kbd" x-show="! loading">Esc</span>
                    <x-filament::loading-indicator class="h-4 w-4" x-show="loading" x-cloak />
                </label>
                <div class="ay-palette-list" role="listbox">
                    <template x-for="(item, i) in items" :key="item.section + item.label + i">
                        <div>
                            <div class="ay-palette-group" x-show="i === 0 || items[i - 1].section !== item.section" x-text="item.section"></div>
                            <button type="button" class="ay-palette-item" role="option" :data-active="i === active" :aria-selected="i === active"
                                    x-on:mouseenter="active = i" x-on:click="go(item)">
                                <span style="flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="item.label"></span>
                                <small x-text="item.hint"></small>
                            </button>
                        </div>
                    </template>
                    <div class="ay-empty" x-show="! items.length && ! loading">چیزی پیدا نشد.</div>
                </div>
            </div>
        </div>
    </template>
</div>
