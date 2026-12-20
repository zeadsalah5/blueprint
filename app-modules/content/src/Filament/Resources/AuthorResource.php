<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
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
use Filament\Tables\Table;
use Finishing\Content\Models\Author;
use Finishing\Core\Filament\Support\LocaleTabs;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * The engineers who sign the articles.
 *
 * Their own records rather than a flag on `users`, because an author is
 * public and outlives the staff login — and most users will never be one.
 * The credentials repeater is the E-E-A-T line blueprint section 5 asks for:
 * a real qualification, not a job title repeated.
 */
class AuthorResource extends Resource
{
    protected static ?string $model = Author::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'المحتوى';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'كاتب';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الكُتّاب';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('الأساسيات')
                ->columns(2)
                ->schema([
                    TextInput::make('slug')
                        ->label('المسار (بحروف لاتينية)')
                        ->required()
                        ->maxLength(120)
                        ->unique(ignoreRecord: true)
                        ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                        ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state))
                        ->helperText('صفحة الكاتب نفسها تأتي في المرحلة 08؛ المسار محجوز من الآن.'),

                    Select::make('user_id')
                        ->label('حساب الموظف')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->helperText('اختياري. حذف الحساب لا يحذف الكاتب ولا توقيعه على المقالات.'),

                    Toggle::make('is_active')->label('ظاهر')->default(true),
                ]),

            Section::make('الاسم والنبذة')
                ->schema([
                    LocaleTabs::make(fn (string $locale): array => [
                        TextInput::make("name.{$locale}")
                            ->label('الاسم')
                            ->required(LocaleTabs::isRequired($locale))
                            ->maxLength(120),

                        TextInput::make("role.{$locale}")
                            ->label('المسمى')
                            ->maxLength(120),

                        Textarea::make("bio.{$locale}")
                            ->label('النبذة')
                            ->rows(4)
                            ->maxLength(600),
                    ], 'author-locales'),
                ]),

            Section::make('الخبرات')
                ->schema([
                    Repeater::make('credentials')
                        ->label('المؤهلات والخبرات')
                        ->schema([
                            LocaleTabs::make(fn (string $locale): array => [
                                TextInput::make("text_{$locale}")
                                    ->label('السطر')
                                    ->required(LocaleTabs::isRequired($locale))
                                    ->maxLength(120),
                            ], 'credential-locales'),
                        ])
                        ->addActionLabel('أضف سطرًا')
                        ->reorderable()
                        ->collapsed()
                        ->itemLabel(fn (array $state): ?string => $state['text_ar'] ?? null)
                        ->helperText('مؤهل حقيقي أو سنوات خبرة. لا تكتب ما لا يمكن التحقق منه.'),
                ]),

            Section::make('الصورة')
                ->schema([
                    SpatieMediaLibraryFileUpload::make('portrait')
                        ->label('الصورة الشخصية')
                        ->collection(Author::MEDIA_PORTRAIT)
                        ->image()
                        ->imageEditor()
                        ->avatar()
                        ->maxSize(4096),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('الاسم')->searchable(),
                TextColumn::make('role')->label('المسمى')->placeholder('—'),
                TextColumn::make('posts_count')->label('مقالات')->counts('posts')->alignCenter(),
                IconColumn::make('is_active')->label('ظاهر')->boolean(),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuthors::route('/'),
            'create' => Pages\CreateAuthor::route('/create'),
            'edit' => Pages\EditAuthor::route('/{record}/edit'),
        ];
    }
}
