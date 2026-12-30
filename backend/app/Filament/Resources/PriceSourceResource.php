<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PriceSourceResource\Pages;
use App\Models\PriceSource;
use App\Pricing\PriceService;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PriceSourceResource extends Resource
{
    protected static ?string $model = PriceSource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?string $modelLabel = 'منبع قیمت';

    protected static ?string $pluralModelLabel = 'منابع قیمت';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_PRICING;

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام')->required(),
            TextInput::make('priority')->label('اولویت')->helperText('عدد کمتر یعنی منبع اصلی‌تر.')->integer()->minValue(1)->required(),
            TextInput::make('interval_seconds')->label('فاصلهٔ دریافت (ثانیه)')->integer()->minValue(10)->required(),
            TextInput::make('stale_after_seconds')->label('کهنه بعد از (ثانیه)')->helperText('قیمت قدیمی‌تر از این، فقط وقتی منبع دیگری نباشد استفاده می‌شود.')->integer()->minValue(30)->required(),
            Toggle::make('is_enabled')->label('فعال'),
            Toggle::make('via_relay')->label('از طریق واسط خارج از ایران'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('priority')
            ->paginated(false)
            ->poll('15s')
            ->columns([
                TextColumn::make('name')->label('منبع')->description(fn (PriceSource $r) => $r->key),
                TextColumn::make('priority')->label('اولویت')->sortable(),
                ToggleColumn::make('is_enabled')->label('فعال'),
                TextColumn::make('interval_seconds')->label('فاصله')->suffix(' ث'),
                TextColumn::make('health')->label('وضعیت')->badge()
                    ->state(fn (PriceSource $r) => match (true) {
                        ! $r->is_enabled => 'غیرفعال',
                        $r->last_error !== null => 'خطا',
                        $r->last_success_at === null => 'هنوز اجرا نشده',
                        default => 'سالم',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'سالم' => 'success', 'خطا' => 'danger', default => 'gray'
                    }),
                TextColumn::make('last_success_at')->label('آخرین موفقیت')->since()->placeholder('—'),
                TextColumn::make('last_error')->label('آخرین خطا')->limit(50)->tooltip(fn (PriceSource $r) => $r->last_error)->placeholder('—'),
            ])
            ->headerActions([
                Action::make('refresh')->label('دریافت همین الان')->icon(Heroicon::OutlinedArrowPath)
                    ->action(function () {
                        $report = app(PriceService::class)->collect(true);
                        $changed = app(PriceService::class)->publish();
                        $failed = array_filter($report);
                        Notification::make()
                            ->title(count($changed).' قیمت تغییر کرد')
                            ->body($failed ? 'خطا: '.implode('، ', array_keys($failed)) : 'همهٔ منابع جواب دادند.')
                            ->{$failed ? 'warning' : 'success'}()
                            ->send();
                    }),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function canCreate(): bool
    {
        return false;   // a new source needs an adapter class in code first (App\Pricing\SourceRegistry)
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPriceSources::route('/'),
            'edit' => Pages\EditPriceSource::route('/{record}/edit'),
        ];
    }
}
