<?php

namespace App\Filament\Pages;

use App\Admin\SiteMaintenance;
use App\Pricing\PriceService;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Health of every moving part, one-click cache clearing and database backups. */
class System extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $navigationLabel = 'سیستم و نگهداری';

    protected static ?string $title = 'سیستم و نگهداری';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_SYSTEM;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'system';

    protected string $view = 'filament.pages.system';

    public function getSubheading(): ?string
    {
        return 'وضعیت هر بخش از سایت، پاک کردن کش و پشتیبان دیتابیس';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clearCache')->label('پاک کردن کش سایت')->icon(Heroicon::OutlinedSparkles)
                ->requiresConfirmation()
                ->modalHeading('کش سایت پاک شود؟')
                ->modalDescription('کش برنامه، صفحه‌های کامپایل‌شده و تنظیمات ذخیره‌شده پاک و دوباره ساخته می‌شوند. قیمت‌های زنده حفظ می‌شوند. کدهای ورود پیامکی که هنوز استفاده نشده‌اند باطل می‌شوند و مشتری باید کد تازه بگیرد.')
                ->modalSubmitActionLabel('پاک کن')
                ->action(function (SiteMaintenance $m) {
                    $m->clearCache();
                    Notification::make()->title('کش سایت پاک شد.')->body('صفحه‌ها از این لحظه با داده‌های تازه ساخته می‌شوند.')->success()->send();
                }),
            Action::make('refreshPrices')->label('دریافت قیمت‌ها الان')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->action(function (PriceService $prices) {
                    $report = $prices->collect(force: true);
                    $prices->publish();
                    $failed = array_keys(array_filter($report));
                    Notification::make()->title('قیمت‌ها دوباره محاسبه شد.')
                        ->body($failed ? 'منبع‌های بی‌پاسخ: '.implode('، ', $failed) : 'همهٔ منبع‌ها پاسخ دادند.')
                        ->{$failed ? 'warning' : 'success'}()->send();
                }),
            Action::make('backup')->label('پشتیبان‌گیری الان')->icon(Heroicon::OutlinedCircleStack)->color('gray')
                ->requiresConfirmation()->modalHeading('از دیتابیس پشتیبان گرفته شود؟')
                ->modalDescription('یک فایل کامل از دیتابیس در سرور ذخیره می‌شود. پشتیبان‌های قدیمی‌تر از ۱۴ روز خودکار پاک می‌شوند.')
                ->action(function (SiteMaintenance $m) {
                    $m->backupNow()
                        ? Notification::make()->title('پشتیبان ساخته شد.')->success()->send()
                        : Notification::make()->title('پشتیبان‌گیری انجام نشد.')->body('جزئیات در لاگ سرور است.')->danger()->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        $m = app(SiteMaintenance::class);

        return ['health' => $m->health(), 'backups' => array_slice($m->backups(), 0, 10), 'm' => $m];
    }
}
