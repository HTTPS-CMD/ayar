<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PriceOverrideResource\Pages;
use App\Models\Instrument;
use App\Models\PriceOverride;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PriceOverrideResource extends Resource
{
    protected static ?string $model = PriceOverride::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?string $modelLabel = 'قیمت دستی';

    protected static ?string $pluralModelLabel = 'قیمت‌های دستی';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_PRICING;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('instrument_id')
                ->label('نماد')
                ->options(Instrument::orderBy('sort')->pluck('name_fa', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('price')
                ->label('قیمت')
                ->helperText('تومان برای قیمت‌های ایرانی، دلار برای اونس.')
                ->numeric()->minValue(0)->required(),
            DateTimePicker::make('expires_at')
                ->label('اعتبار تا')
                ->helperText('خالی بگذارید تا قیمت قفل بماند تا وقتی که دستی حذفش کنید.')
                ->seconds(false)
                ->after('now'),
            TextInput::make('note')->label('توضیح')->maxLength(255),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('instrument.name_fa')->label('نماد')->searchable(),
                TextColumn::make('price')->label('قیمت')->numeric(decimalPlaces: 2)->sortable(),
                TextColumn::make('expires_at')->label('اعتبار تا')->dateTime('Y-m-d H:i')->placeholder('قفل (بدون انقضا)'),
                TextColumn::make('status')->label('وضعیت')->badge()
                    ->state(fn (PriceOverride $r) => $r->expires_at === null || $r->expires_at->isFuture() ? 'فعال' : 'منقضی')
                    ->color(fn (string $state) => $state === 'فعال' ? 'success' : 'gray'),
                TextColumn::make('note')->label('توضیح')->limit(40),
                TextColumn::make('creator.name')->label('ثبت‌کننده'),
                TextColumn::make('created_at')->label('زمان ثبت')->dateTime('Y-m-d H:i'),
            ])
            ->filters([
                TernaryFilter::make('active')->label('فعال')
                    ->queries(
                        true: fn (Builder $q) => $q->active(),
                        false: fn (Builder $q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()),
                    ),
            ])
            ->recordActions([
                Action::make('expire')->label('پایان')->icon(Heroicon::OutlinedStop)->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (PriceOverride $r) => $r->expires_at === null || $r->expires_at->isFuture())
                    ->action(fn (PriceOverride $r) => $r->update(['expires_at' => now()])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPriceOverrides::route('/'),
            'create' => Pages\CreatePriceOverride::route('/create'),
            'edit' => Pages\EditPriceOverride::route('/{record}/edit'),
        ];
    }
}
