<?php

namespace App\Providers;

use App\Admin\AdminAlerts;
use App\Filament\Sales\Widgets\RevenueChart;
use App\Filament\Sales\Widgets\SalesStats;
use App\Filament\Sales\Widgets\TopProducts;
use App\Shop\Gateway\PaymentGateway;
use App\Shop\Gateway\ShetabitGateway;
use App\Shop\ProductPricer;
use App\Sms\SmsSender;
use Filament\Pages\BasePage;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Livewire\Mechanisms\ComponentRegistry;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One price snapshot per request / job.
        $this->app->scoped(ProductPricer::class);
        $this->app->bind(PaymentGateway::class, ShetabitGateway::class);
        $this->app->singleton(SmsSender::class, fn () => SmsSender::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The sales report widgets live outside Filament/Widgets so they stay off the dashboard;
        // that also means Filament does not register them, and Livewire needs their names for updates.
        foreach ([SalesStats::class, RevenueChart::class, TopProducts::class] as $widget) {
            Livewire::component(app(ComponentRegistry::class)->getName($widget), $widget);
        }

        AdminAlerts::register();

        // Admin tables and forms share one behaviour: roomy pages, a save bar that stays in view.
        BasePage::stickyFormActions();
        Table::configureUsing(fn (Table $table) => $table
            ->paginated([10, 25, 50, 100])->defaultPaginationPageOption(25)
            ->striped()
            ->persistFiltersInSession()
            ->persistSortInSession());

        RateLimiter::for('public-api', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('sell-requests', fn (Request $request) => [Limit::perHour(5)->by($request->ip()), Limit::perDay(3)->by((string) $request->input('mobile'))]);
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('account', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
    }
}
