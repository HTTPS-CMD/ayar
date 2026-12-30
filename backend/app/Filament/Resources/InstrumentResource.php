<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InstrumentResource\Pages;
use App\Models\Instrument;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InstrumentResource extends Resource
{
    protected static ?string $model = Instrument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?string $modelLabel = 'نماد';

    protected static ?string $pluralModelLabel = 'نمادهای قیمت';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_PRICING;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_fa')->label('نام')->required(),
            TextInput::make('tag_fa')->label('برچسب کارت'),
            Select::make('group')->label('گروه')->options(Instrument::GROUPS)->required(),
            TextInput::make('sort')->label('ترتیب')->integer(),
            Toggle::make('is_visible')->label('نمایش در سایت'),
            Toggle::make('in_ticker')->label('در نوار بالای سایت'),
            Toggle::make('in_calculator')->label('در ماشین‌حساب'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->paginated(false)
            ->columns([
                TextColumn::make('name_fa')->label('نام')->description(fn (Instrument $r) => $r->slug)->searchable(),
                TextColumn::make('group')->label('گروه')->formatStateUsing(fn ($state) => Instrument::GROUPS[$state] ?? $state)->badge(),
                TextColumn::make('unit')->label('واحد')->formatStateUsing(fn ($state) => Instrument::UNITS[$state] ?? $state),
                ToggleColumn::make('is_visible')->label('نمایش'),
                ToggleColumn::make('in_ticker')->label('نوار بالا'),
                ToggleColumn::make('in_calculator')->label('ماشین‌حساب'),
            ])
            ->filters([SelectFilter::make('group')->label('گروه')->options(Instrument::GROUPS)])
            ->recordActions([EditAction::make()]);
    }

    public static function canCreate(): bool
    {
        return false;   // the formulas for each instrument live in App\Pricing\PricingEngine
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstruments::route('/'),
            'edit' => Pages\EditInstrument::route('/{record}/edit'),
        ];
    }
}
