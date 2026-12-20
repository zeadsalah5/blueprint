<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
use Finishing\Content\Models\PostCategory;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\Support\Icons;
use Finishing\Seo\Filament\Support\SeoFields;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Blog categories.
 *
 * The count column is of published articles, because that is the number the
 * public tile shows — and a category with none of them is not served at all.
 */
class PostCategoryResource extends Resource
{
    protected static ?string $model = PostCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'المحتوى';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'تصنيف';
    }

    public static function getPluralModelLabel(): string
    {
        return 'تصنيفات المدونة';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('الأساسيات')
                ->columns(2)
                ->schema([
                    // One shared Latin slug for both locales (ADR 26).
                    TextInput::make('slug')
                        ->label('المسار (بحروف لاتينية)')
                        ->required()
                        ->maxLength(120)
                        ->unique(ignoreRecord: true)
                        ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                        ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),

                    TextInput::make('icon')
                        ->label('الأيقونة')
                        ->datalist(array_keys(Icons::all()))
                        ->helperText('من مجموعة Lucide التي يرسمها الموقع.'),

                    TextInput::make('sort')->label('الترتيب')->numeric()->integer()->default(0)->required(),

                    Toggle::make('is_active')->label('ظاهر')->default(true),
                ]),

            Section::make('الاسم والوصف')
                ->schema([
                    LocaleTabs::make(fn (string $locale): array => [
                        TextInput::make("name.{$locale}")
                            ->label('الاسم')
                            ->required(LocaleTabs::isRequired($locale))
                            ->maxLength(120),

                        Textarea::make("description.{$locale}")
                            ->label('الوصف')
                            ->rows(3)
                            ->maxLength(300),
                    ], 'category-locales'),
                ]),

            SeoFields::section()->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('الاسم')->searchable(),
                TextColumn::make('slug')->label('المسار')->badge(),
                TextColumn::make('posts_count')
                    ->label('مقالات منشورة')
                    ->counts(['posts' => fn ($query) => $query->published()])
                    ->alignCenter(),
                IconColumn::make('is_active')->label('ظاهر')->boolean(),
                TextColumn::make('sort')->label('الترتيب')->alignCenter(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPostCategories::route('/'),
            'create' => Pages\CreatePostCategory::route('/create'),
            'edit' => Pages\EditPostCategory::route('/{record}/edit'),
        ];
    }
}
