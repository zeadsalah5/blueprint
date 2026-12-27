<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Finishing\Content\Filament\Support\ArticleBodyBlocks;
use Finishing\Content\Models\Post;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Filament\RelationManagers\FaqsRelationManager;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Seo\Filament\Support\SeoFields;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Articles on the staff panel.
 *
 * The status select offers draft and archived only, the same rule the service
 * resource follows (ADR 33): publishing sets a date and refreshes the
 * sitemap, so it goes through its own action rather than a dropdown an editor
 * can change by accident.
 */
class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'المحتوى';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'مقال';
    }

    public static function getPluralModelLabel(): string
    {
        return 'المقالات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('الأساسيات')
                ->columns(2)
                ->schema([
                    Select::make('post_category_id')
                        ->label('التصنيف')
                        ->relationship('category', 'slug')
                        ->getOptionLabelFromRecordUsing(static fn ($record): string => (string) $record->getTranslation('name', 'ar'))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->native(false),

                    Select::make('author_id')
                        ->label('الكاتب')
                        ->relationship('author', 'slug')
                        ->getOptionLabelFromRecordUsing(static fn ($record): string => (string) $record->getTranslation('name', 'ar'))
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->helperText('مقال بلا كاتب لا يصدر بيانات Person، وهو ما يضعف مؤشرات الخبرة.'),

                    // One shared Latin slug for both locales (ADR 26).
                    TextInput::make('slug')
                        ->label('المسار (بحروف لاتينية)')
                        ->required()
                        ->maxLength(120)
                        ->unique(ignoreRecord: true)
                        ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                        ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),

                    Toggle::make('is_featured')
                        ->label('مقال مختار')
                        ->helperText('يظهر في صدر صفحة المدونة. واحد فقط يظهر، وهو الأحدث.'),
                ]),

            Section::make('العنوان والمقتطف')
                ->schema([
                    LocaleTabs::make(fn (string $locale): array => [
                        TextInput::make("title.{$locale}")
                            ->label('العنوان')
                            ->required(LocaleTabs::isRequired($locale))
                            ->maxLength(200),

                        Textarea::make("excerpt.{$locale}")
                            ->label('المقتطف')
                            ->rows(3)
                            ->maxLength(400)
                            ->helperText('يظهر في البطاقة وفي نتيجة البحث. اتركه فارغًا ليُستخدم أول سطر من المقال.'),
                    ], 'post-locales'),
                ]),

            Section::make('المقال')
                ->schema([ArticleBodyBlocks::make()]),

            Section::make('الصورة')
                ->schema([
                    SpatieMediaLibraryFileUpload::make('cover')
                        ->label('صورة الغلاف')
                        ->collection(Post::MEDIA_COVER)
                        ->image()
                        ->imageEditor()
                        ->maxSize(6144),
                ]),

            Section::make('النشر')
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->label('الحالة')
                        // Publishing is an Action, not a dropdown (ADR 33).
                        // `published` is offered only to a record that already is, or saving
                        // an edit to it would be refused. The status, not isPublished():
                        // a future date does not count as published there.
                        ->options(static fn (?Post $record): array => [
                            ...($record?->status === PublishStatus::Published
                                ? [PublishStatus::Published->value => PublishStatus::Published->label()]
                                : []),
                            PublishStatus::Draft->value => PublishStatus::Draft->label(),
                            PublishStatus::Archived->value => PublishStatus::Archived->label(),
                        ])
                        ->default(PublishStatus::Draft->value)
                        ->required()
                        ->native(false),

                    DateTimePicker::make('published_at')
                        ->label('تاريخ النشر')
                        ->seconds(false)
                        ->helperText('تاريخ في المستقبل يبقي المقال مخفيًا حتى يحين.'),
                ]),

            SeoFields::section()->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('العنوان')
                    ->searchable()
                    ->wrap()
                    ->limit(70),

                TextColumn::make('category.name')
                    ->label('التصنيف')
                    ->badge(),

                TextColumn::make('author.name')
                    ->label('الكاتب')
                    ->placeholder('—'),

                TextColumn::make('reading_minutes')
                    ->label('دقائق')
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(static fn (PublishStatus $state): string => $state->label())
                    ->color(static fn (PublishStatus $state): string => $state->color()),

                IconColumn::make('is_featured')
                    ->label('مختار')
                    ->boolean(),

                TextColumn::make('published_at')
                    ->label('نُشر')
                    ->dateTime('Y-m-d')
                    ->timezone('Africa/Cairo')
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(PublishStatus::options()),
                SelectFilter::make('post_category_id')
                    ->label('التصنيف')
                    ->relationship('category', 'slug')
                    ->getOptionLabelFromRecordUsing(static fn ($record): string => (string) $record->getTranslation('name', 'ar')),
                TernaryFilter::make('is_featured')->label('مختار'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()]);
    }

    /**
     * @return list<class-string>
     */
    public static function getRelations(): array
    {
        return [FaqsRelationManager::class];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
