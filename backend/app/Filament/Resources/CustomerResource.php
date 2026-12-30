<?php

namespace App\Filament\Resources;

use App\Admin\CsvExport;
use App\Admin\Jalali;
use App\Filament\Resources\CustomerResource\Pages;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'customers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'کاربر';

    protected static ?string $pluralModelLabel = 'مشتریان و مدیران';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_CUSTOMERS;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام'),
            TextInput::make('mobile')->label('موبایل')->disabled(),
            TextInput::make('national_code')->label('کد ملی'),
            Toggle::make('is_admin')->label('دسترسی به پنل مدیریت')
                ->helperText('برای ورود به پنل، کاربر به ایمیل و رمز هم نیاز دارد (php artisan ayar:admin).')
                ->disabled(fn (?User $record) => $record?->id === auth()->id()),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('name')->label('نام')->placeholder('—')->searchable(),
            TextColumn::make('mobile')->label('موبایل')->searchable()->placeholder('—'),
            TextColumn::make('orders_count')->label('سفارش‌ها')->counts('orders'),
            IconColumn::make('is_admin')->label('مدیر')->boolean(),
            TextColumn::make('email')->label('ایمیل')->placeholder('—')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('created_at')->label('عضویت')->sortable()->formatStateUsing(fn ($state) => Jalali::format($state, 'd MMMM y')),
        ])
            ->filters([
                TernaryFilter::make('is_admin')->label('مدیر'),
                Filter::make('buyers')->label('فقط خریداران')->toggle()
                    ->query(fn ($q) => $q->whereHas('orders', fn ($o) => $o->whereNotNull('paid_at'))),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    CsvExport::bulkAction('customers', [
                        'نام' => 'name', 'موبایل' => 'mobile', 'ایمیل' => 'email', 'مدیر' => 'is_admin',
                        'سفارش‌ها' => fn ($u) => $u->orders()->count(),
                        'عضویت' => fn ($u) => Jalali::format($u->created_at, 'y/MM/dd'),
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
            'index' => Pages\ListCustomers::route('/'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
