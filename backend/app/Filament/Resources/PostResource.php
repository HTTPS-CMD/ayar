<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\Instrument;
use App\Models\Post;
use App\Providers\Filament\AdminPanelProvider;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $modelLabel = 'مقاله';

    protected static ?string $pluralModelLabel = 'مجله';

    protected static string|\UnitEnum|null $navigationGroup = AdminPanelProvider::GROUP_CONTENT;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Section::make()->columnSpan(2)->schema([
                    TextInput::make('title')->label('عنوان')->required()->maxLength(200),
                    TextInput::make('slug')->label('نامک (انگلیسی، در آدرس صفحه)')->required()->alphaDash()->unique(ignoreRecord: true)
                        ->helperText('مثلاً silver-purity-guide'),
                    Textarea::make('excerpt')->label('خلاصه')->rows(2)->maxLength(400)->helperText('در فهرست مجله و نتایج جستجو نشان داده می‌شود.'),
                    RichEditor::make('body')->label('متن')->required()
                        ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('posts')
                        ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['blockquote', 'bulletList', 'orderedList'], ['table', 'attachFiles'], ['undo', 'redo']]),
                ]),
                Section::make()->columnSpan(1)->schema([
                    Select::make('status')->label('وضعیت')->options(['draft' => 'پیش‌نویس', 'published' => 'منتشرشده'])->default('draft')->required()->live(),
                    DateTimePicker::make('published_at')->label('زمان انتشار')->default(now())->seconds(false)
                        ->required(fn ($get) => $get('status') === 'published'),
                    Select::make('category_id')->label('دسته')->relationship('category', 'name')->preload()
                        ->createOptionForm([
                            TextInput::make('name')->label('نام')->required(),
                            TextInput::make('slug')->label('نامک')->required()->alphaDash(),
                        ]),
                    FileUpload::make('cover')->label('تصویر شاخص')->image()->disk('public')->directory('posts')->maxSize(4096),
                    Select::make('related_instruments')->label('قیمت‌های مرتبط کنار مقاله')->multiple()
                        ->options(fn () => Instrument::where('is_visible', true)->orderBy('sort')->pluck('name_fa', 'slug')),
                    TextInput::make('seo_title')->label('عنوان برای گوگل')->maxLength(70)->helperText('اگر خالی باشد، عنوان مقاله.'),
                    Textarea::make('seo_description')->label('توضیح برای گوگل')->rows(3)->maxLength(160),
                ]),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('عنوان')->searchable()->limit(60),
                TextColumn::make('category.name')->label('دسته')->placeholder('—'),
                TextColumn::make('status')->label('وضعیت')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'published' ? 'منتشرشده' : 'پیش‌نویس')
                    ->color(fn ($state) => $state === 'published' ? 'success' : 'gray'),
                TextColumn::make('published_at')->label('انتشار')->dateTime('Y-m-d H:i')->sortable()->placeholder('—'),
            ])
            ->filters([SelectFilter::make('status')->label('وضعیت')->options(['draft' => 'پیش‌نویس', 'published' => 'منتشرشده'])])
            ->recordActions([EditAction::make()]);
    }

    public static function mutateAuthor(array $data): array
    {
        $data['author_id'] ??= auth()->id();
        $data['slug'] = Str::lower($data['slug']);

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
