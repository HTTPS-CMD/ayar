<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use App\Shop\ProductPricer;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $modelLabel = 'محصول';

    protected static ?string $pluralModelLabel = 'محصولات';

    protected static string|\UnitEnum|null $navigationGroup = 'فروشگاه';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('مشخصات')->columns(2)->schema([
                TextInput::make('name_fa')->label('نام')->required()->columnSpanFull(),
                TextInput::make('slug')->label('نامک (انگلیسی، در آدرس صفحه)')->required()->unique(ignoreRecord: true)->alphaDash(),
                Select::make('brand_id')->label('برند')->relationship('brand', 'name_fa')->preload(),
                Select::make('metal')->label('فلز')->options(Product::METALS)->required()->live(),
                Select::make('make')->label('نوع ساخت')->options(Product::MAKES)->required(),
                TextInput::make('weight_grams')->label('وزن (گرم)')->numeric()->minValue(0.001)->required()->helperText('۱ اونس = ۳۱٫۱۰۳۵ گرم'),
                TextInput::make('purity')->label('عیار')->numeric()->required()->helperText('نقره: ۹۹۹٫۹، ۹۹۵، ۹۹۰، ۹۲۵ · طلا: ۹۹۵ یا ۹۹۹٫۹ (بر پایهٔ ۲۴)، ۷۵۰ (بر پایهٔ ۱۸)'),
                TextInput::make('badge_fa')->label('برچسب کارت')->placeholder('مثلاً پرفروش'),
                TextInput::make('sort')->label('ترتیب')->integer()->default(0),
            ]),
            Section::make('قیمت‌گذاری')->description('قیمت = وزن × نرخ هر گرم همان عیار × (۱ + اجرت) + هزینهٔ ثابت؛ گرد شده به هزار تومان. قیمت در دیتابیس ذخیره نمی‌شود.')->columns(3)->schema([
                TextInput::make('wage_pct')->label('اجرت')->numeric()->required()->default(0)
                    ->formatStateUsing(fn ($state) => $state !== null ? round($state * 100, 4) : null)
                    ->dehydrateStateUsing(fn ($state) => (float) $state / 100)
                    ->suffix('٪'),
                TextInput::make('fixed_fee')->label('هزینهٔ ثابت')->integer()->minValue(0)->default(0)->suffix('تومان'),
                TextInput::make('stock')->label('موجودی')->integer()->minValue(0)->required()->default(0),
                Toggle::make('is_active')->label('در فروشگاه نمایش داده شود')->default(true),
                Toggle::make('is_sample')->label('محصول نمونه (نه واقعی)'),
            ]),
            Section::make('تصاویر و توضیح')->schema([
                FileUpload::make('images')->label('تصاویر')->image()->multiple()->reorderable()->disk('public')->directory('products')->maxSize(4096),
                Textarea::make('description')->label('توضیح')->rows(4),
                KeyValue::make('specs')->label('مشخصات فنی')->keyLabel('ویژگی')->valueLabel('مقدار'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name_fa')->label('نام')->searchable()->description(fn (Product $p) => $p->is_sample ? 'نمونه' : null),
                TextColumn::make('metal')->label('فلز')->badge()->formatStateUsing(fn ($state) => Product::METALS[$state] ?? $state),
                TextColumn::make('weight_grams')->label('وزن')->formatStateUsing(fn ($state, Product $p) => $p->weightLabel()),
                TextColumn::make('purity')->label('عیار'),
                TextColumn::make('wage_pct')->label('اجرت')->formatStateUsing(fn ($state) => round($state * 100, 2).'%'),
                TextColumn::make('live_price')->label('قیمت الان')
                    ->state(fn (Product $p) => app(ProductPricer::class)->tryPrice($p)['price'] ?? null)
                    ->numeric()->placeholder('—'),
                TextInputColumn::make('stock')->label('موجودی')->type('number')->rules(['integer', 'min:0'])->width('100px'),
                ToggleColumn::make('is_active')->label('فعال'),
            ])
            ->filters([
                SelectFilter::make('metal')->label('فلز')->options(Product::METALS),
                SelectFilter::make('brand_id')->label('برند')->relationship('brand', 'name_fa'),
                TernaryFilter::make('is_sample')->label('نمونه'),
            ])
            ->recordActions([
                ReplicateAction::make()->label('کپی')->excludeAttributes(['slug'])
                    ->mutateRecordDataUsing(fn (array $data) => $data + ['slug' => $data['slug'] ?? null])
                    ->beforeReplicaSaved(fn (Product $replica) => $replica->slug = $replica->slug.'-copy-'.substr(uniqid(), -4)),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
