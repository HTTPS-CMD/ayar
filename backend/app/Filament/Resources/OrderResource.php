<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $modelLabel = 'سفارش';

    protected static ?string $pluralModelLabel = 'سفارش‌ها';

    protected static string|\UnitEnum|null $navigationGroup = 'فروشگاه';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('status', 'paid')->count()
            + Order::where('status', 'pending_payment')->whereHas('payments', fn ($q) => $q->where('status', 'review'))->count();

        return $n ? (string) $n : null;   // paid but not yet handled
    }

    public static function statusColor(?string $s): string
    {
        return match ($s) {
            'paid' => 'warning', 'processing', 'ready', 'shipped' => 'info', 'delivered' => 'success',
            'cancelled', 'failed' => 'danger', default => 'gray',
        };
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('سفارش')->columns(3)->schema([
                TextEntry::make('code')->label('شماره'),
                TextEntry::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)->color(fn ($state) => self::statusColor($state)),
                TextEntry::make('total')->label('مبلغ (تومان)')->numeric(),
                TextEntry::make('created_at')->label('ثبت')->dateTime('Y-m-d H:i'),
                TextEntry::make('paid_at')->label('پرداخت')->dateTime('Y-m-d H:i')->placeholder('—'),
                TextEntry::make('latestPayment.reference_id')->label('کد پیگیری')->placeholder('—'),
            ]),
            Section::make('خریدار و تحویل')->columns(3)->schema([
                TextEntry::make('recipient_name')->label('نام'),
                TextEntry::make('recipient_mobile')->label('موبایل'),
                TextEntry::make('national_code')->label('کد ملی'),
                TextEntry::make('delivery_method')->label('روش تحویل')->formatStateUsing(fn ($state) => Order::DELIVERY[$state] ?? $state),
                TextEntry::make('address')->label('آدرس')->placeholder('—')->columnSpan(2),
                TextEntry::make('postal_code')->label('کد پستی')->placeholder('—'),
                TextEntry::make('note')->label('توضیح مشتری')->placeholder('—')->columnSpan(2),
            ]),
            Section::make('اقلام')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(6)->schema([
                    TextEntry::make('name_fa')->label('کالا')->columnSpan(2),
                    TextEntry::make('quantity')->label('تعداد'),
                    TextEntry::make('base_rate')->label('نرخ هر گرم')->numeric(),
                    TextEntry::make('reference_999_rate')->label('نرخ مرجع ۹۹۹٫۹ / ۲۴')->numeric()->placeholder('—'),
                    TextEntry::make('line_total')->label('جمع')->numeric(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('latestPayment'))
            ->poll('30s')
            ->columns([
                TextColumn::make('code')->label('شماره')->searchable(),
                TextColumn::make('recipient_name')->label('خریدار')->description(fn (Order $o) => $o->recipient_mobile)->searchable(['recipient_name', 'recipient_mobile']),
                TextColumn::make('total')->label('مبلغ (تومان)')->numeric()->sortable(),
                TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)->color(fn ($state) => self::statusColor($state))
                    ->description(fn (Order $o) => $o->latestPayment?->status === 'review' ? 'پرداخت نیاز به بررسی دارد' : null),
                TextColumn::make('delivery_method')->label('تحویل')->formatStateUsing(fn ($state) => $state === 'post' ? 'پست' : 'حضوری'),
                TextColumn::make('created_at')->label('ثبت')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label('وضعیت')->options(Order::STATUSES)])
            ->recordActions([
                ViewAction::make(),
                self::recheckAction(),
                self::statusAction(),
                Action::make('invoice')->label('فاکتور')->icon(Heroicon::OutlinedDocumentText)
                    ->visible(fn (Order $o) => $o->isPaid())
                    ->url(fn (Order $o) => route('admin.invoice', $o), shouldOpenInNewTab: true),
            ]);
    }

    /** A payment whose verification failed for an unclear reason: ask the gateway again. */
    public static function recheckAction(): Action
    {
        return Action::make('recheck')->label('بررسی دوبارهٔ پرداخت')->icon(Heroicon::OutlinedShieldCheck)->color('warning')
            ->visible(fn (Order $o) => $o->latestPayment?->status === 'review')
            ->requiresConfirmation()
            ->modalDescription(fn (Order $o) => 'خطای قبلی: '.$o->latestPayment?->error)
            ->action(function (Order $o) {
                $order = app(\App\Shop\CheckoutService::class)->recheck($o->latestPayment);
                \Filament\Notifications\Notification::make()
                    ->title($order->isPaid() ? 'پرداخت تأیید شد.' : ($order->latestPayment()->first()?->status === 'review' ? 'درگاه هنوز پاسخ روشنی نداد.' : 'درگاه پرداخت را تأیید نکرد؛ سفارش لغو شد.'))
                    ->{$order->isPaid() ? 'success' : 'warning'}()->send();
            });
    }

    public static function statusAction(): Action
    {
        return Action::make('status')->label('تغییر وضعیت')->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (Order $o) => $o->isPaid())
            ->schema([Select::make('status')->label('وضعیت جدید')->required()
                ->options(array_intersect_key(Order::STATUSES, array_flip(['paid', 'processing', 'ready', 'shipped', 'delivered', 'cancelled'])))])
            ->fillForm(fn (Order $o) => ['status' => $o->status])
            ->action(fn (Order $o, array $data) => $o->update(['status' => $data['status']]));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
