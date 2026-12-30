<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BrandResource\Pages;
use App\Models\Brand;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class BrandResource extends Resource
{
    protected static ?string $model = Brand::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $modelLabel = 'برند';

    protected static ?string $pluralModelLabel = 'برندها';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_CATALOG;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_fa')->label('نام')->required(),
            TextInput::make('slug')->label('نامک (انگلیسی)')->required()->unique(ignoreRecord: true)->alphaDash(),
            TextInput::make('country_fa')->label('کشور'),
            TextInput::make('sort')->label('ترتیب')->integer()->default(0),
            FileUpload::make('logo')->label('لوگو')->image()->disk('public')->directory('brands'),
            Toggle::make('is_active')->label('فعال')->default(true),
            Textarea::make('description')->label('توضیح')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->columns([
            ImageColumn::make('logo')->label('')->disk('public')->square(),
            TextColumn::make('name_fa')->label('نام')->searchable(),
            TextColumn::make('country_fa')->label('کشور'),
            TextColumn::make('products_count')->label('محصولات')->counts('products'),
            ToggleColumn::make('is_active')->label('فعال'),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBrands::route('/'),
            'create' => Pages\CreateBrand::route('/create'),
            'edit' => Pages\EditBrand::route('/{record}/edit'),
        ];
    }
}
