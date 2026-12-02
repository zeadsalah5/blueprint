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
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Filament\Support\LocaleTabs;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Service categories. A simple resource — the form is small enough to live in
 * a modal, and categories are reordered far more often than they are edited.
 */
class ServiceCategoryResource extends Resource
{
    protected static ?string $model = ServiceCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'الكتالوج';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'قسم خدمات';
    }

    public static function getPluralModelLabel(): string
    {
        return 'أقسام الخدمات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                // One shared Latin slug for both locales (ADR 26).
                TextInput::make('slug')
                    ->label('المسار (بحروف لاتينية)')
                    ->required()
                    ->maxLength(120)
                    ->unique(ignoreRecord: true)
                    ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                    ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),

                // Lucide icon name, stroke 1.75 (CLAUDE.md). A name, not an
                // SVG, so the public template can render it from the sprite.
                TextInput::make('icon')
                    ->label('أيقونة Lucide')
                    ->maxLength(60)
                    ->placeholder('home'),

                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("name.{$locale}")
                        ->label('الاسم')
                        ->required(LocaleTabs::isRequired($locale))
                        ->maxLength(160),
                    Textarea::make("summary.{$locale}")
                        ->label('ملخّص')
                        ->rows(3)
                        ->maxLength(320),
                ]),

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
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')
                    ->label('القسم')
                    ->description(static fn (ServiceCategory $record): string => (string) $record->getTranslation('name', 'ar'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('services_count')
                    ->label('عدد الخدمات')
                    ->counts('services'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(static fn (PublishStatus $state): string => $state->label())
                    ->color(static fn (PublishStatus $state): string => $state->color())
                    ->sortable(),
            ])
            ->defaultSort('sort')
            // Drag-sort, as the phase asks for categories as well as services.
            ->reorderable('sort')
            ->filters([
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
            'index' => Pages\ManageServiceCategories::route('/'),
        ];
    }
}
