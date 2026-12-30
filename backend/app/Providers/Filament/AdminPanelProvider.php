<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** Sidebar groups in the order an admin works through the day. */
    public const GROUP_SALES = 'فروش';

    public const GROUP_CATALOG = 'کاتالوگ';

    public const GROUP_CUSTOMERS = 'مشتریان';

    public const GROUP_PRICING = 'قیمت‌گذاری';

    public const GROUP_CONTENT = 'محتوا';

    public const GROUP_SYSTEM = 'سیستم';

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('عیار · پنل مدیریت')
            ->brandLogo(fn () => view('components.admin.brand'))
            ->brandLogoHeight('2.25rem')
            ->colors([
                'primary' => Color::hex('#C29330'),
                'gray' => Color::Stone,   // warm and quiet; a custom brown went gold in the dark shades
                'info' => Color::hex('#4a7fc1'),
                'success' => Color::hex('#2f9a69'),
                'warning' => Color::hex('#d49a1a'),
                'danger' => Color::hex('#cc4b3c'),
            ])
            // Relative: asset() runs before the proxy headers are trusted and would build an http:// address.
            ->font('Vazirmatn', url: '/fonts/vazirmatn.css', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->spa()
            ->spaUrlExceptions(fn (): array => [url('/admin/system/backups/*'), url('/admin/orders/*/invoice')])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->maxContentWidth(Width::Full)
            ->unsavedChangesAlerts()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->navigationGroups([
                NavigationGroup::make(self::GROUP_SALES),
                NavigationGroup::make(self::GROUP_CATALOG),
                NavigationGroup::make(self::GROUP_CUSTOMERS),
                NavigationGroup::make(self::GROUP_PRICING),
                NavigationGroup::make(self::GROUP_CONTENT),
                NavigationGroup::make(self::GROUP_SYSTEM)->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn () => view('components.admin.topbar-tools'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('components.admin.command-palette'))
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
