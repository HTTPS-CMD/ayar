<?php

namespace App\Filament\Resources;

use App\Admin\CsvExport;
use App\Admin\Jalali;
use App\Filament\Resources\SellRequestResource\Pages;
use App\Models\Product;
use App\Models\SellRequest;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SellRequestResource extends Resource
{
    protected static ?string $model = SellRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?string $modelLabel = 'درخواست فروش';

    protected static ?string $pluralModelLabel = 'فروش به عیار';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_SALES;

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $n = SellRequest::where('status', 'new')->count();

        return $n ? (string) $n : null;
    }

    public static function statusColor(?string $state): string
    {
        return match ($state) {
            'new' => 'warning', 'contacted', 'assayed' => 'info', 'bought' => 'success', 'rejected' => 'danger', default => 'gray',
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('درخواست')->columns(3)->schema([
                TextEntry::make('code')->label('شماره'),
                TextEntry::make('name')->label('نام'),
                TextEntry::make('mobile')->label('موبایل')->url(fn (SellRequest $record) => "tel:{$record->mobile}"),
                TextEntry::make('metal')->label('فلز')->formatStateUsing(fn ($state) => Product::METALS[$state] ?? $state),
                TextEntry::make('form')->label('نوع')->formatStateUsing(fn ($state) => SellRequest::FORMS[$state] ?? $state),
                TextEntry::make('weight_grams')->label('وزن تقریبی (گرم)')->numeric(3),
                TextEntry::make('purity')->label('عیار اعلامی')->placeholder('نامشخص'),
                TextEntry::make('city')->label('شهر')->placeholder('—'),
                TextEntry::make('quoted_rate')->label('نرخ هر گرم هنگام درخواست')->numeric()->placeholder('—'),
                TextEntry::make('note')->label('توضیح مشتری')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('پیگیری')->schema([
                Select::make('status')->label('وضعیت')->options(SellRequest::STATUSES)->required(),
                Textarea::make('admin_note')->label('یادداشت داخلی')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('30s')
            ->columns([
                TextColumn::make('code')->label('شماره')->searchable(),
                TextColumn::make('name')->label('نام')->description(fn (SellRequest $record) => $record->mobile)->searchable(['name', 'mobile']),
                TextColumn::make('metal')->label('فلز')->badge()->formatStateUsing(fn ($state) => Product::METALS[$state] ?? $state),
                TextColumn::make('form')->label('نوع')->formatStateUsing(fn ($state) => SellRequest::FORMS[$state] ?? $state),
                TextColumn::make('weight_grams')->label('وزن (گرم)')->numeric(1)->sortable(),
                TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => SellRequest::STATUSES[$state] ?? $state)->color(fn ($state) => self::statusColor($state)),
                TextColumn::make('created_at')->label('ثبت')->sortable()
                    ->formatStateUsing(fn ($state) => Jalali::format($state))->tooltip(fn (SellRequest $record) => $record->created_at?->format('Y-m-d H:i')),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options(SellRequest::STATUSES),
                SelectFilter::make('metal')->label('فلز')->options(Product::METALS),
            ])
            ->recordActions([
                Action::make('call')->label('تماس')->icon(Heroicon::OutlinedPhone)->url(fn (SellRequest $record) => "tel:{$record->mobile}"),
                EditAction::make()->label('پیگیری'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    CsvExport::bulkAction('sell-requests', [
                        'شماره' => 'code', 'نام' => 'name', 'موبایل' => 'mobile',
                        'فلز' => fn (SellRequest $r) => Product::METALS[$r->metal] ?? $r->metal,
                        'نوع' => fn (SellRequest $r) => SellRequest::FORMS[$r->form] ?? $r->form,
                        'وزن (گرم)' => 'weight_grams', 'وضعیت' => fn (SellRequest $r) => SellRequest::STATUSES[$r->status] ?? $r->status,
                        'ثبت' => fn (SellRequest $r) => Jalali::format($r->created_at, 'y/MM/dd HH:mm'),
                    ]),
                ])->label('کارهای گروهی'),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSellRequests::route('/'),
            'edit' => Pages\EditSellRequest::route('/{record}/edit'),
        ];
    }
}
