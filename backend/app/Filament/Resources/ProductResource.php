<?php

namespace App\Filament\Resources;

use App\Admin\CsvExport;
use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use App\Providers\Filament\AdminPanelProvider;
use App\Shop\ProductPricer;
use App\Shop\Reports\DashboardReport;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $modelLabel = 'محصول';

    protected static ?string $pluralModelLabel = 'محصولات';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_CATALOG;

    protected static ?int $navigationSort = 1;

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
                TextColumn::make('name_fa')->label('نام')->searchable()->sortable()->description(fn (Product $p) => $p->is_sample ? 'نمونه' : null),
                TextColumn::make('brand.name_fa')->label('برند')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('metal')->label('فلز')->badge()->formatStateUsing(fn ($state) => Product::METALS[$state] ?? $state)
                    ->color(fn ($state) => $state === 'gold' ? 'primary' : 'gray')->toggleable(),
                TextColumn::make('weight_grams')->label('وزن')->sortable()->formatStateUsing(fn ($state, Product $p) => $p->weightLabel())->toggleable(),
                TextColumn::make('purity')->label('عیار')->toggleable(),
                TextColumn::make('wage_pct')->label('اجرت')->sortable()->formatStateUsing(fn ($state) => round($state * 100, 2).'%')->toggleable(),
                TextColumn::make('fixed_fee')->label('هزینهٔ ثابت')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('live_price')->label('قیمت الان')
                    ->state(fn (Product $p) => app(ProductPricer::class)->tryPrice($p)['price'] ?? null)
                    ->numeric()->placeholder('—'),
                TextInputColumn::make('stock')->label('موجودی')->type('number')->rules(['integer', 'min:0'])->width('100px')->sortable(),
                ToggleColumn::make('is_active')->label('فعال'),
                TextColumn::make('updated_at')->label('آخرین تغییر')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('low_stock')->label('موجودی کم (فعال، '.DashboardReport::fa(DashboardReport::LOW_STOCK).' یا کمتر)')->toggle()
                    ->query(fn (Builder $q) => $q->where('is_active', true)->where('stock', '<=', DashboardReport::LOW_STOCK)),
                SelectFilter::make('metal')->label('فلز')->options(Product::METALS),
                SelectFilter::make('brand_id')->label('برند')->relationship('brand', 'name_fa'),
                TernaryFilter::make('is_active')->label('فعال'),
                TernaryFilter::make('is_sample')->label('نمونه'),
            ])
            ->recordActions([
                ReplicateAction::make()->label('کپی')->excludeAttributes(['slug'])
                    ->mutateRecordDataUsing(fn (array $data) => $data + ['slug' => $data['slug'] ?? null])
                    ->beforeReplicaSaved(fn (Product $replica) => $replica->slug = $replica->slug.'-copy-'.substr(uniqid(), -4)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('pricing')->label('تغییر اجرت و هزینهٔ ثابت')->icon(Heroicon::OutlinedCalculator)
                        ->modalHeading('اجرت و هزینهٔ ثابت محصولات انتخاب‌شده')
                        ->modalDescription('فقط خانه‌هایی که پر کنید تغییر می‌کنند. قیمت فروشگاه از همین لحظه با مقدار تازه حساب می‌شود.')
                        ->schema([
                            TextInput::make('wage_pct')->label('اجرت تازه')->numeric()->minValue(0)->maxValue(100)->suffix('٪')
                                ->helperText('خالی بگذارید تا اجرت هر محصول همان بماند.'),
                            TextInput::make('fixed_fee')->label('هزینهٔ ثابت تازه')->integer()->minValue(0)->suffix('تومان'),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $changes = array_filter([
                                'wage_pct' => filled($data['wage_pct'] ?? null) ? (float) $data['wage_pct'] / 100 : null,
                                'fixed_fee' => filled($data['fixed_fee'] ?? null) ? (int) $data['fixed_fee'] : null,
                            ], fn ($v) => $v !== null);
                            if (! $changes) {
                                Notification::make()->title('چیزی برای تغییر وارد نشد.')->warning()->send();

                                return;
                            }
                            // One save per product, so every change lands in the activity log.
                            $records->each(fn (Product $p) => $p->update($changes));
                            Notification::make()->title(DashboardReport::fa($records->count()).' محصول به‌روز شد.')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('activate')->label('فعال کردن')->icon(Heroicon::OutlinedEye)
                        ->action(fn (Collection $records) => $records->each(fn (Product $p) => $p->update(['is_active' => true])))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('deactivate')->label('غیرفعال کردن')->icon(Heroicon::OutlinedEyeSlash)->color('warning')
                        ->requiresConfirmation()->modalDescription('این محصولات از فروشگاه پنهان می‌شوند و کسی نمی‌تواند سفارششان بدهد.')
                        ->action(fn (Collection $records) => $records->each(fn (Product $p) => $p->update(['is_active' => false])))
                        ->deselectRecordsAfterCompletion(),
                    CsvExport::bulkAction('products', [
                        'نام' => 'name_fa', 'نامک' => 'slug', 'فلز' => fn (Product $p) => Product::METALS[$p->metal] ?? $p->metal,
                        'وزن (گرم)' => 'weight_grams', 'عیار' => 'purity', 'اجرت (٪)' => fn (Product $p) => round($p->wage_pct * 100, 4),
                        'هزینهٔ ثابت' => 'fixed_fee', 'قیمت الان' => fn (Product $p) => app(ProductPricer::class)->tryPrice($p)['price'] ?? '',
                        'موجودی' => 'stock', 'فعال' => 'is_active',
                    ]),
                ])->label('کارهای گروهی'),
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
