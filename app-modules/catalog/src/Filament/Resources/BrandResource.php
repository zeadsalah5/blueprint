<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Models\Brand;
use Finishing\Core\Filament\Support\LocaleTabs;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Manufacturers whose products the company fits.
 *
 * `website` and `country` are facts about a third party: left blank they stay
 * blank. Nothing on this screen is invented on the brand's behalf.
 */
class BrandResource extends Resource
{
    protected static ?string $model = Brand::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'الخامات';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'ماركة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الماركات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('slug')
                    ->label('المسار (بحروف لاتينية)')
                    ->required()
                    ->maxLength(120)
                    ->unique(ignoreRecord: true)
                    ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                    ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),

                TextInput::make('website')
                    ->label('الموقع الرسمي')
                    ->url()
                    ->maxLength(255),

                TextInput::make('country')
                    ->label('بلد المنشأ')
                    ->maxLength(80),

                TextInput::make('sort')
                    ->label('الترتيب')
                    ->numeric()
                    ->integer()
                    ->default(0)
                    ->required(),

                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("name.{$locale}")
                        ->label('الاسم')
                        ->required(LocaleTabs::isRequired($locale))
                        ->maxLength(160),
                    Textarea::make("description.{$locale}")
                        ->label('نبذة')
                        ->rows(3),
                ]),

                SpatieMediaLibraryFileUpload::make('logo')
                    ->label('الشعار')
                    ->collection(Brand::MEDIA_LOGO)
                    ->image()
                    ->maxSize(2048),

                Toggle::make('is_active')
                    ->label('مُفعَّلة')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('logo')
                    ->label('الشعار')
                    ->collection(Brand::MEDIA_LOGO)
                    ->conversion('thumb'),

                TextColumn::make('slug')
                    ->label('الماركة')
                    ->description(static fn (Brand $record): string => (string) $record->getTranslation('name', 'ar'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('country')
                    ->label('بلد المنشأ')
                    ->placeholder('—'),

                TextColumn::make('materials_count')
                    ->label('عدد الخامات')
                    ->counts('materials'),

                IconColumn::make('is_active')
                    ->label('مُفعَّلة')
                    ->boolean(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBrands::route('/'),
        ];
    }
}
