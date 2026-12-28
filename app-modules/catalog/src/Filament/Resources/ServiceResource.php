<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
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
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Actions\PublishService;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\ServiceCardVariant;
use Finishing\Catalog\Filament\Support\CatalogOptions;
use Finishing\Catalog\Filament\Support\ServiceBodyBlocks;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Filament\RelationManagers\FaqsRelationManager;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\Filament\Support\PhotoColumn;
use Finishing\Seo\Filament\Support\SeoFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Services on the staff panel.
 *
 * This form is the acceptance criterion for the phase: a service with Builder
 * blocks, images and both languages, created and published without touching
 * code. Publishing goes through the PublishService Action rather than flipping
 * the column here — a Filament resource holds no logic (CLAUDE.md), and the
 * Action is what fires ContentPublished for the sitemap.
 */
class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'الكتالوج';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'خدمة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الخدمات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('الأساسيات')
                    ->columns(2)
                    ->schema([
                        Select::make('service_category_id')
                            ->label('القسم')
                            ->options(fn (): array => CatalogOptions::labelled(ServiceCategory::class))
                            ->required()
                            ->searchable()
                            ->native(false),

                        // One shared Latin slug for both locales (ADR 26), with
                        // a real unique index behind it.
                        TextInput::make('slug')
                            ->label('المسار (بحروف لاتينية)')
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true)
                            ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                            ->helperText('حروف لاتينية صغيرة وشرطات فقط — نفس المسار للعربية والإنجليزية')
                            ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),

                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("name.{$locale}")
                                ->label('الاسم')
                                ->required(LocaleTabs::isRequired($locale))
                                ->maxLength(160),
                            Textarea::make("summary.{$locale}")
                                ->label('ملخّص قصير')
                                ->rows(3)
                                ->maxLength(320),
                        ]),
                    ]),

                Section::make('الصور')
                    ->columns(2)
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('hero')
                            ->label('صورة الغلاف')
                            ->collection(Service::MEDIA_HERO)
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120),

                        SpatieMediaLibraryFileUpload::make('card')
                            ->label('صورة الكارت')
                            ->collection(Service::MEDIA_CARD)
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120),
                    ]),

                Section::make('المحتوى')
                    ->schema([
                        ServiceBodyBlocks::make(),
                    ]),

                Section::make('السعر والعرض')
                    ->columns(2)
                    ->schema([
                        // Piasters in the database, pounds in the form. Left
                        // empty, the public card shows no price at all — the
                        // rule is never an invented figure.
                        TextInput::make('starting_price')
                            ->label('السعر يبدأ من (جنيه)')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('اتركه فارغًا إذا لم يتحدد سعر — لن يُعرض أي رقم')
                            ->dehydrateStateUsing(static fn (mixed $state): ?int => ($state === null || $state === '')
                                ? null
                                : (int) round(((float) $state) * 100)),

                        Select::make('price_unit')
                            ->label('وحدة السعر')
                            ->options(PriceUnit::options())
                            ->default(PriceUnit::SquareMetre->value)
                            ->native(false),

                        Select::make('card_variant')
                            ->label('شكل الكارت')
                            ->options(ServiceCardVariant::options())
                            ->default('standard')
                            ->required()
                            ->native(false),

                        TextInput::make('sort')
                            ->label('الترتيب')
                            ->numeric()
                            ->integer()
                            ->default(0)
                            ->required(),

                        Toggle::make('is_featured')
                            ->label('مميّز على الصفحة الرئيسية'),

                        // Publishing is not offered here on purpose: only the
                        // PublishService Action stamps published_at and fires
                        // ContentPublished, so it stays behind the «نشر» button.
                        Select::make('status')
                            ->label('الحالة')
                            // `published` is offered only to a service that already is: the
                            // locked field is still validated against this list on every save.
                            ->options(static fn (?Service $record): array => $record?->isPublished()
                                ? [PublishStatus::Published->value => PublishStatus::Published->label()]
                                : [
                                    PublishStatus::Draft->value => PublishStatus::Draft->label(),
                                    PublishStatus::Archived->value => PublishStatus::Archived->label(),
                                ])
                            ->default(PublishStatus::Draft->value)
                            ->native(false)
                            ->disabled(static fn (?Service $record): bool => $record?->isPublished() ?? false)
                            ->dehydrated(static fn (?Service $record): bool => ! ($record?->isPublished() ?? false))
                            ->helperText(static fn (?Service $record): string => $record?->isPublished()
                                ? 'الخدمة منشورة بالفعل، وأي تعديل تحفظه يظهر على الموقع.'
                                : 'النشر من زر «نشر» في قائمة الخدمات، حتى تُسجَّل العملية وتُحدَّث خريطة الموقع'),
                    ]),

                SeoFields::section()->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('media'))
            ->columns([
                TextColumn::make('slug')
                    ->label('الخدمة')
                    ->description(static fn (Service $record): string => (string) $record->getTranslation('name', 'ar'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                PhotoColumn::make(Service::MEDIA_CARD),

                TextColumn::make('category.slug')
                    ->label('القسم')
                    ->badge()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(static fn (PublishStatus $state): string => $state->label())
                    ->color(static fn (PublishStatus $state): string => $state->color())
                    ->sortable(),

                IconColumn::make('is_featured')
                    ->label('مميّز')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('published_at')
                    ->label('تاريخ النشر')
                    ->dateTime('Y-m-d H:i')
                    ->timezone('Africa/Cairo')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->defaultSort('sort')
            // Drag-sort writes straight to the `sort` column.
            ->reorderable('sort')
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(PublishStatus::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('نشر')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('نشر الخدمة')
                    ->modalDescription('ستظهر الخدمة على الموقع وتُضاف إلى خريطة الموقع.')
                    ->visible(static fn (Service $record): bool => ! $record->isPublished())
                    ->action(static function (Service $record, PublishService $publish): void {
                        $publish->handle($record);
                    }),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    /**
     * @return array<int, class-string>
     */
    public static function getRelations(): array
    {
        return [
            RelationManagers\AreasRelationManager::class,
            FaqsRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
