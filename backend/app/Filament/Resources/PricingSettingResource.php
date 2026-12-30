<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PricingSettingResource\Pages;
use App\Models\PricingSetting;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class PricingSettingResource extends Resource
{
    protected static ?string $model = PricingSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $modelLabel = 'ضریب';

    protected static ?string $pluralModelLabel = 'ضریب‌ها و فرمول';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_PRICING;

    protected static ?int $navigationSort = 2;

    public const GROUPS = ['silver' => 'نقره', 'gold' => 'طلا', 'spread' => 'اسپرد خرید', 'rounding' => 'گرد کردن', 'sources' => 'منابع', 'shop' => 'فروشگاه'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('label_fa')->label('عنوان')->disabled(),
            TextInput::make('value')->label('مقدار')->numeric()->required()
                ->helperText(fn (?PricingSetting $record) => $record?->help_fa),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->paginated(false)
            ->defaultGroup(Group::make('group')->label('گروه')->getTitleFromRecordUsing(fn (PricingSetting $r) => self::GROUPS[$r->group] ?? $r->group))
            ->columns([
                TextColumn::make('label_fa')->label('عنوان')->description(fn (PricingSetting $r) => $r->help_fa)->wrap(),
                TextInputColumn::make('value')->label('مقدار')->type('number')->step('any')->rules(['required', 'numeric'])->width('160px'),
                TextColumn::make('updated_at')->label('آخرین تغییر')->since(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPricingSettings::route('/'),
            'edit' => Pages\EditPricingSetting::route('/{record}/edit'),
        ];
    }
}
