<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\MaterialCategory;
use Finishing\Core\Filament\Support\LocaleTabs;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Families of materials: tiles, paint, sanitaryware, aluminium.
 */
class MaterialCategoryResource extends Resource
{
    protected static ?string $model = MaterialCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'الخامات';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'قسم خامات';
    }

    public static function getPluralModelLabel(): string
    {
        return 'أقسام الخامات';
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

                TextInput::make('icon')
                    ->label('أيقونة Lucide')
                    ->maxLength(60),

                // Only pre-fills the unit when adding a material; it never
                // constrains one.
                Select::make('default_unit')
                    ->label('وحدة القياس الافتراضية')
                    ->options(PriceUnit::options())
                    ->native(false),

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
                    Textarea::make("summary.{$locale}")
                        ->label('ملخّص')
                        ->rows(3),
                ]),

                Toggle::make('is_active')
                    ->label('مُفعَّل')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')
                    ->label('القسم')
                    ->description(static fn (MaterialCategory $record): string => (string) $record->getTranslation('name', 'ar'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('materials_count')
                    ->label('عدد الخامات')
                    ->counts('materials'),

                IconColumn::make('is_active')
                    ->label('مُفعَّل')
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
            'index' => Pages\ManageMaterialCategories::route('/'),
        ];
    }
}
