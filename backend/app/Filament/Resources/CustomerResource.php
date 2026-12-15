<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'customers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'کاربر';

    protected static ?string $pluralModelLabel = 'کاربران';

    protected static string|\UnitEnum|null $navigationGroup = 'فروشگاه';

    protected static ?int $navigationSort = 4;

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
            TextColumn::make('created_at')->label('عضویت')->dateTime('Y-m-d'),
        ])->recordActions([EditAction::make()]);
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
