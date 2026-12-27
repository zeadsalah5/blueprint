<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Filament\Resources;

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
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Portfolio\Filament\RelationManagers\ImagesRelationManager;
use Finishing\Portfolio\Filament\RelationManagers\TestimonialsRelationManager;
use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Seo\Filament\Support\SeoFields;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Case studies on the staff panel.
 *
 * This is where the evidence behind the whole SEO strategy is entered: a
 * published project in an area is what lets that area's service x area
 * landing page publish at all. The form says so, because an editor filling
 * it in has no other way to know.
 */
class ShowcaseProjectResource extends Resource
{
    protected static ?string $model = ShowcaseProject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'المحتوى';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'مشروع';
    }

    public static function getPluralModelLabel(): string
    {
        return 'معرض الأعمال';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('الأساسيات')
                ->columns(2)
                ->schema([
                    Select::make('service_id')
                        ->label('الخدمة الرئيسية')
                        ->relationship('service', 'slug')
                        ->getOptionLabelFromRecordUsing(static fn ($record): string => (string) $record->getTranslation('name', 'ar'))
                        ->searchable()->preload()->required()->native(false),

                    Select::make('area_id')
                        ->label('المنطقة')
                        ->relationship('area', 'slug')
                        ->getOptionLabelFromRecordUsing(static fn ($record): string => $record->indentedName('ar'))
                        ->searchable()->preload()->required()->native(false)
                        ->helperText('نشر مشروع هنا هو ما يسمح بنشر صفحة «الخدمة × هذه المنطقة».'),

                    Select::make('services')
                        ->label('الخدمات المنفذة')
                        ->relationship('services', 'slug')
                        ->getOptionLabelFromRecordUsing(static fn ($record): string => (string) $record->getTranslation('name', 'ar'))
                        ->multiple()->searchable()->preload()->native(false),

                    Select::make('finishing_level_id')
                        ->label('مستوى التشطيب')
                        ->relationship('finishingLevel', 'slug')
                        ->getOptionLabelFromRecordUsing(static fn ($record): string => (string) $record->getTranslation('name', 'ar'))
                        ->searchable()->preload()->native(false),

                    Select::make('property_type')
                        ->label('نوع الوحدة')
                        ->options(PropertyType::options())
                        ->required()->native(false),

                    TextInput::make('slug')
                        ->label('المسار (بحروف لاتينية)')
                        ->required()->maxLength(140)->unique(ignoreRecord: true)
                        ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                        ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),
                ]),

            Section::make('الأرقام')
                ->columns(3)
                ->description('كل رقم اختياري، ولا يظهر في الصفحة إلا إذا كُتب. لا تخمّن.')
                ->schema([
                    TextInput::make('area_sqm')->label('المساحة (م²)')->numeric()->integer()->minValue(1),
                    TextInput::make('duration_weeks')->label('مدة التنفيذ (أسابيع)')->numeric()->integer()->minValue(1),
                    TextInput::make('completed_year')->label('سنة التنفيذ')->numeric()->integer()->minValue(2000)->maxValue((int) date('Y') + 1),
                ]),

            Section::make('النصوص')
                ->schema([
                    LocaleTabs::make(fn (string $locale): array => [
                        TextInput::make("title.{$locale}")
                            ->label('العنوان')->required(LocaleTabs::isRequired($locale))->maxLength(200),
                        Textarea::make("summary.{$locale}")->label('الملخص')->rows(3)->maxLength(500),
                        Textarea::make("challenges.{$locale}")->label('التحديات')->rows(4),
                        Textarea::make("solutions.{$locale}")->label('الحلول')->rows(4),
                    ], 'project-locales'),
                ]),

            Section::make('الصورة الرئيسية')
                ->schema([
                    SpatieMediaLibraryFileUpload::make('cover')
                        ->label('صورة الغلاف')
                        ->collection(ShowcaseProject::MEDIA_COVER)
                        ->image()->imageEditor()->maxSize(8192),
                ]),

            Section::make('النشر')
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->label('الحالة')
                        // Publishing is an Action (ADR 33).
                        // `published` is offered only to a record that already is, or saving
                        // an edit to it would be refused. The status, not isPublished():
                        // a future date does not count as published there.
                        ->options(static fn (?ShowcaseProject $record): array => [
                            ...($record?->status === PublishStatus::Published
                                ? [PublishStatus::Published->value => PublishStatus::Published->label()]
                                : []),
                            PublishStatus::Draft->value => PublishStatus::Draft->label(),
                            PublishStatus::Archived->value => PublishStatus::Archived->label(),
                        ])
                        ->default(PublishStatus::Draft->value)->required()->native(false),

                    DateTimePicker::make('published_at')->label('تاريخ النشر')->seconds(false),

                    Toggle::make('is_featured')->label('مشروع مميز')->helperText('يتصدّر صفحة الأعمال.'),
                ]),

            SeoFields::section()->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('المشروع')->searchable()->wrap()->limit(60),
                TextColumn::make('area.name')->label('المنطقة')->badge(),
                TextColumn::make('service.name')->label('الخدمة'),
                TextColumn::make('property_type')
                    ->label('النوع')
                    ->formatStateUsing(static fn (PropertyType $state): string => $state->label()),
                TextColumn::make('images_count')->label('صور')->counts('images')->alignCenter(),
                TextColumn::make('status')
                    ->label('الحالة')->badge()
                    ->formatStateUsing(static fn (PublishStatus $state): string => $state->label())
                    ->color(static fn (PublishStatus $state): string => $state->color()),
                IconColumn::make('is_featured')->label('مميز')->boolean(),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(PublishStatus::options()),
                SelectFilter::make('property_type')->label('النوع')->options(PropertyType::options()),
                SelectFilter::make('area_id')
                    ->label('المنطقة')
                    ->relationship('area', 'slug')
                    ->getOptionLabelFromRecordUsing(static fn ($record): string => $record->indentedName('ar')),
                TernaryFilter::make('is_featured')->label('مميز'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()]);
    }

    /**
     * @return list<class-string>
     */
    public static function getRelations(): array
    {
        return [
            ImagesRelationManager::class,
            TestimonialsRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShowcaseProjects::route('/'),
            'create' => Pages\CreateShowcaseProject::route('/create'),
            'edit' => Pages\EditShowcaseProject::route('/{record}/edit'),
        ];
    }
}
