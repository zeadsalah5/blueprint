<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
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
use Filament\Tables\Table;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Core\Filament\Support\LocaleTabs;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * The four finishing levels.
 *
 * No price field anywhere on this screen: a level's rate is time-versioned
 * commercial data and belongs to `price_rules` in phase 07 (ADR 11). What an
 * editor maintains here is the description and the included checklist, and a
 * level stays inactive until both are written — a level with no description
 * must never render.
 */
class FinishingLevelResource extends Resource
{
    protected static ?string $model = FinishingLevel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'الكتالوج';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'مستوى تشطيب';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مستويات التشطيب';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                // The key is the QualityTier enum value and is what the
                // calculator joins on in phase 07, so it is fixed once.
                Select::make('key')
                    ->label('المفتاح')
                    ->options(QualityTier::options())
                    ->required()
                    ->native(false)
                    ->unique(ignoreRecord: true)
                    ->disabledOn('edit'),

                TextInput::make('slug')
                    ->label('المسار (بحروف لاتينية)')
                    ->required()
                    ->maxLength(120)
                    ->unique(ignoreRecord: true)
                    ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                    ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),

                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("name.{$locale}")
                        ->label('الاسم')
                        ->required(LocaleTabs::isRequired($locale))
                        ->maxLength(120),
                    Textarea::make("summary.{$locale}")
                        ->label('الوصف')
                        ->rows(3),
                    Repeater::make("included.{$locale}")
                        ->label('يشمل')
                        ->simple(
                            TextInput::make('item')
                                ->label('بند')
                                ->maxLength(200)
                        )
                        ->addActionLabel('إضافة بند')
                        ->reorderable()
                        ->helperText('ما يشمله هذا المستوى فعلًا — لا تكتب بندًا غير متفق عليه'),
                ]),

                TextInput::make('sort')
                    ->label('الترتيب')
                    ->numeric()
                    ->integer()
                    ->default(0)
                    ->required(),

                Toggle::make('is_active')
                    ->label('ظاهر على الموقع')
                    ->helperText('لا تُفعّله قبل كتابة الوصف والبنود'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label('المستوى')
                    ->badge()
                    ->formatStateUsing(static fn (QualityTier $state): string => $state->label())
                    ->color(static fn (QualityTier $state): string => $state->color())
                    ->sortable(),

                TextColumn::make('slug')
                    ->label('المسار')
                    ->copyable(),

                IconColumn::make('is_active')
                    ->label('ظاهر')
                    ->boolean(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageFinishingLevels::route('/'),
        ];
    }
}
