<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\KeyValue;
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
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Filament\Support\CatalogOptions;
use Finishing\Catalog\Models\Brand;
use Finishing\Catalog\Models\Material;
use Finishing\Catalog\Models\MaterialCategory;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\ValueObjects\Money;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * The materials catalogue.
 *
 * The price field is pounds in the form and integer piasters in the column
 * (CLAUDE.md: money is never a float). Left empty, the public page shows no
 * price — a material catalogued before its price is agreed is normal, and a
 * guessed figure is not allowed.
 */
class MaterialResource extends Resource
{
    protected static ?string $model = Material::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'الخامات';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'خامة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الخامات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('الأساسيات')
                    ->columns(2)
                    ->schema([
                        Select::make('material_category_id')
                            ->label('القسم')
                            ->options(fn (): array => CatalogOptions::labelled(MaterialCategory::class))
                            ->required()
                            ->searchable()
                            ->native(false),

                        Select::make('brand_id')
                            ->label('الماركة')
                            ->options(fn (): array => CatalogOptions::labelled(Brand::class))
                            ->searchable()
                            ->native(false)
                            ->helperText('اتركها فارغة إذا كانت الخامة بدون ماركة محددة'),

                        TextInput::make('slug')
                            ->label('المسار (بحروف لاتينية)')
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true)
                            ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                            ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),

                        Select::make('quality_tier')
                            ->label('مستوى الجودة')
                            ->options(QualityTier::options())
                            ->required()
                            ->native(false),

                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("name.{$locale}")
                                ->label('الاسم')
                                ->required(LocaleTabs::isRequired($locale))
                                ->maxLength(160),
                            Textarea::make("description.{$locale}")
                                ->label('الوصف')
                                ->rows(3),
                        ]),
                    ]),

                Section::make('السعر والمواصفات')
                    ->columns(2)
                    ->schema([
                        Select::make('unit')
                            ->label('وحدة القياس')
                            ->options(PriceUnit::options())
                            ->required()
                            ->native(false),

                        TextInput::make('price')
                            ->label('السعر (جنيه)')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('اتركه فارغًا إذا لم يُتفق على سعر — لن يُعرض أي رقم')
                            ->formatStateUsing(static fn (mixed $state): ?string => $state instanceof Money
                                ? $state->toDecimalString()
                                : null)
                            ->dehydrateStateUsing(static fn (mixed $state): ?int => ($state === null || $state === '')
                                ? null
                                : (int) round(((float) $state) * 100)),

                        KeyValue::make('specifications')
                            ->label('المواصفات')
                            ->keyLabel('الخاصية')
                            ->valueLabel('القيمة')
                            ->addActionLabel('إضافة مواصفة')
                            ->columnSpanFull(),
                    ]),

                Section::make('الصور والعرض')
                    ->columns(2)
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('gallery')
                            ->label('الصور')
                            ->collection(Material::MEDIA_GALLERY)
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->maxSize(5120)
                            ->columnSpanFull(),

                        Select::make('status')
                            ->label('الحالة')
                            ->options(PublishStatus::options())
                            ->default(PublishStatus::Draft->value)
                            ->required()
                            ->native(false),

                        TextInput::make('sort')
                            ->label('الترتيب')
                            ->numeric()
                            ->integer()
                            ->default(0)
                            ->required(),

                        Toggle::make('is_featured')
                            ->label('مميّزة'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('gallery')
                    ->label('صورة')
                    ->collection(Material::MEDIA_GALLERY)
                    ->conversion('thumb')
                    ->limit(1),

                TextColumn::make('slug')
                    ->label('الخامة')
                    ->description(static fn (Material $record): string => (string) $record->getTranslation('name', 'ar'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category.slug')
                    ->label('القسم')
                    ->badge(),

                TextColumn::make('brand.slug')
                    ->label('الماركة')
                    ->placeholder('—'),

                TextColumn::make('quality_tier')
                    ->label('الجودة')
                    ->badge()
                    ->formatStateUsing(static fn (QualityTier $state): string => $state->label())
                    ->color(static fn (QualityTier $state): string => $state->color())
                    ->sortable(),

                TextColumn::make('price')
                    ->label('السعر')
                    // Nothing, not a zero, when no price is agreed.
                    ->formatStateUsing(static fn (mixed $state): string => $state instanceof Money
                        ? $state->format()
                        : '—'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(static fn (PublishStatus $state): string => $state->label())
                    ->color(static fn (PublishStatus $state): string => $state->color())
                    ->sortable(),

                IconColumn::make('is_featured')
                    ->label('مميّزة')
                    ->boolean()
                    ->toggleable(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->filters([
                SelectFilter::make('material_category_id')
                    ->label('القسم')
                    ->options(fn (): array => CatalogOptions::labelled(MaterialCategory::class)),
                SelectFilter::make('quality_tier')
                    ->label('الجودة')
                    ->options(QualityTier::options()),
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(PublishStatus::options()),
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
            'index' => Pages\ListMaterials::route('/'),
            'create' => Pages\CreateMaterial::route('/create'),
            'edit' => Pages\EditMaterial::route('/{record}/edit'),
        ];
    }
}
