<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PriceAlertResource\Pages;
use App\Models\PriceAlert;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Read-only: which prices customers watch. Useful for knowing what people care about. */
class PriceAlertResource extends Resource
{
    protected static ?string $model = PriceAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?string $modelLabel = 'هشدار قیمت';

    protected static ?string $pluralModelLabel = 'هشدارهای قیمت';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_CUSTOMERS;

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('user', 'instrument'))
            ->columns([
                TextColumn::make('user.mobile')->label('کاربر')->searchable(),
                TextColumn::make('instrument.name_fa')->label('قیمت'),
                TextColumn::make('direction')->label('شرط')->formatStateUsing(fn ($state) => $state === 'above' ? 'بالاتر از' : 'پایین‌تر از'),
                TextColumn::make('target_price')->label('قیمت هدف')->numeric(),
                TextColumn::make('price_at_creation')->label('قیمت هنگام ثبت')->numeric(),
                IconColumn::make('is_active')->label('فعال')->boolean(),
                TextColumn::make('triggered_at')->label('ارسال شد')->dateTime('Y-m-d H:i')->placeholder('—'),
            ])
            ->filters([TernaryFilter::make('is_active')->label('فعال')]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPriceAlerts::route('/')];
    }
}
