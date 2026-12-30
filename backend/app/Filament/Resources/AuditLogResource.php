<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $modelLabel = 'تغییر';

    protected static ?string $pluralModelLabel = 'گزارش فعالیت';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_SYSTEM;

    protected static ?int $navigationSort = 2;

    private const SUBJECTS = ['PriceOverride' => 'قیمت دستی', 'PricingSetting' => 'ضریب', 'PriceSource' => 'منبع قیمت', 'Product' => 'محصول', 'Brand' => 'برند', 'Order' => 'سفارش', 'SellRequest' => 'فروش به عیار', 'Post' => 'مقاله'];

    private const ACTIONS = ['created' => 'ایجاد', 'updated' => 'ویرایش', 'deleted' => 'حذف'];

    public static function table(Table $table): Table
    {
        $fmt = fn ($state) => is_array($state)
            ? collect($state)->except(['id', 'created_at', 'updated_at'])->map(fn ($v, $k) => "{$k}: ".(is_scalar($v) || $v === null ? var_export($v, true) : json_encode($v)))->implode(' · ')
            : $state;

        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('زمان')->dateTime('Y-m-d H:i:s'),
                TextColumn::make('user.name')->label('کاربر'),
                TextColumn::make('action')->label('کار')->badge()->formatStateUsing(fn ($state) => self::ACTIONS[$state] ?? $state),
                TextColumn::make('subject_type')->label('بخش')->formatStateUsing(fn ($state) => self::SUBJECTS[$state] ?? $state)
                    ->description(fn (AuditLog $r) => '#'.$r->subject_id),
                TextColumn::make('before')->label('قبل')->formatStateUsing($fmt)->wrap(),
                TextColumn::make('after')->label('بعد')->formatStateUsing($fmt)->wrap(),
                TextColumn::make('ip')->label('IP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([SelectFilter::make('subject_type')->label('بخش')->options(self::SUBJECTS)]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAuditLogs::route('/')];
    }
}
