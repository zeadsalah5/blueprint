<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Actions\AssessLandingPage;
use Finishing\Catalog\Actions\PublishLandingPage;
use Finishing\Catalog\Exceptions\LandingPageNotReady;
use Finishing\Catalog\Filament\Support\CatalogOptions;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\Support\Icons;
use Finishing\Seo\Filament\Support\SeoFields;
use UnitEnum;

/**
 * Service x area pages on the staff panel.
 *
 * The form is built around the one thing that matters about these pages:
 * whether they say anything a visitor could not read on the service page.
 * The checklist sits at the top rather than the bottom, and «نشر» refuses
 * while any check fails — a warning the editor could click past would make
 * the whole gate decorative.
 */
class LandingPageResource extends Resource
{
    protected static ?string $model = LandingPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'الكتالوج';

    protected static ?int $navigationSort = 30;

    public static function getModelLabel(): string
    {
        return 'صفحة خدمة × منطقة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'صفحات خدمة × منطقة';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('الصفحة')
                    ->columns(2)
                    ->schema([
                        Select::make('service_id')
                            ->label('الخدمة')
                            ->options(fn (): array => CatalogOptions::labelled(Service::class))
                            ->required()
                            ->searchable()
                            ->native(false),

                        Select::make('area_id')
                            ->label('المنطقة')
                            ->options(fn (): array => Area::query()
                                ->whereNotNull('parent_id')
                                ->orderBy('sort')
                                ->get()
                                ->mapWithKeys(fn (Area $area): array => [$area->id => $area->indentedName()])
                                ->all())
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->helperText('الرابط يتكوّن من مسار الخدمة ومسار المنطقة، فلا يوجد مسار خاص بهذه الصفحة.'),
                    ]),

                Section::make('المحتوى المحلي')
                    ->description('هذا هو سبب وجود الصفحة. اكتب عن هذه المنطقة تحديدًا؛ النص المنسوخ من صفحة أخرى يرفضه النظام عند النشر.')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            Textarea::make("intro.{$locale}")
                                ->label('المقدمة المحلية')
                                ->rows(12)
                                ->required(LocaleTabs::isRequired($locale))
                                ->helperText('300 كلمة على الأقل بالعربية.'),
                        ], 'landing-intro'),

                        Repeater::make('facts')
                            ->label('معلومات عن المنطقة')
                            ->schema([
                                TextInput::make('icon')
                                    ->label('الأيقونة')
                                    ->datalist(array_keys(Icons::all())),
                                LocaleTabs::make(fn (string $locale): array => [
                                    TextInput::make("title_{$locale}")
                                        ->label('البند')
                                        ->required(LocaleTabs::isRequired($locale))
                                        ->maxLength(120),
                                    TextInput::make("text_{$locale}")
                                        ->label('القيمة')
                                        ->maxLength(200),
                                ], 'landing-fact-locales'),
                            ])
                            ->addActionLabel('إضافة بند')
                            ->reorderable()
                            ->collapsed()
                            ->itemLabel(fn (array $state): ?string => $state['title_ar'] ?? null),

                        Repeater::make('steps')
                            ->label('خطوات التنفيذ هنا')
                            ->schema([
                                LocaleTabs::make(fn (string $locale): array => [
                                    TextInput::make("title_{$locale}")
                                        ->label('الخطوة')
                                        ->required(LocaleTabs::isRequired($locale))
                                        ->maxLength(120),
                                    TextInput::make("text_{$locale}")
                                        ->label('الوصف')
                                        ->maxLength(200),
                                ], 'landing-step-locales'),
                                Toggle::make('is_local')
                                    ->label('خطوة خاصة بهذه المنطقة')
                                    ->helperText('مثل تصاريح الكمبوند — تظهر بعلامة مميزة.'),
                            ])
                            ->addActionLabel('إضافة خطوة')
                            ->reorderable()
                            ->collapsed()
                            ->itemLabel(fn (array $state): ?string => $state['title_ar'] ?? null),

                        Repeater::make('faqs')
                            ->label('أسئلة شائعة عن المنطقة')
                            ->schema([
                                LocaleTabs::make(fn (string $locale): array => [
                                    TextInput::make("question_{$locale}")
                                        ->label('السؤال')
                                        ->required(LocaleTabs::isRequired($locale))
                                        ->maxLength(200),
                                    Textarea::make("answer_{$locale}")
                                        ->label('الإجابة')
                                        ->rows(4)
                                        ->required(LocaleTabs::isRequired($locale)),
                                ], 'landing-faq-locales'),
                            ])
                            ->addActionLabel('إضافة سؤال')
                            ->reorderable()
                            ->collapsed()
                            ->itemLabel(fn (array $state): ?string => $state['question_ar'] ?? null),
                    ]),

                SeoFields::section()->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('service.name')->label('الخدمة')->searchable()->sortable(),
                TextColumn::make('area.name')->label('المنطقة')->searchable()->sortable(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (PublishStatus $state): string => $state->label())
                    ->color(fn (PublishStatus $state): string => $state->color()),

                TextColumn::make('similarity_percent')
                    ->label('التشابه')
                    ->suffix('%')
                    ->placeholder('لم يُقَس')
                    ->color(fn (?int $state): string => ($state ?? 0) >= LandingPage::MAXIMUM_SIMILARITY ? 'danger' : 'success')
                    ->sortable(),

                TextColumn::make('published_at')->label('تاريخ النشر')->dateTime('Y-m-d')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(PublishStatus::options()),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('نشر')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->color('success')
                    ->visible(fn (LandingPage $record): bool => ! $record->isPublished())
                    ->requiresConfirmation()
                    ->modalHeading('نشر الصفحة')
                    ->modalDescription(fn (LandingPage $record): string => self::checklist($record))
                    ->action(function (LandingPage $record): void {
                        try {
                            app(PublishLandingPage::class)->handle($record);

                            Notification::make()->success()->title('تم نشر الصفحة')->send();
                        } catch (LandingPageNotReady $exception) {
                            Notification::make()
                                ->danger()
                                ->title('الصفحة غير جاهزة للنشر')
                                ->body(implode("\n", array_map(
                                    static fn ($failure): string => '• '.$failure->message,
                                    $exception->failures,
                                )))
                                ->persistent()
                                ->send();
                        }
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('لا توجد صفحات خدمة × منطقة بعد');
    }

    /**
     * The gate's verdict, in the confirmation dialog, before anyone presses
     * publish — so a refusal is never a surprise.
     */
    private static function checklist(LandingPage $record): string
    {
        $lines = [];

        foreach (app(AssessLandingPage::class)->handle($record) as $result) {
            $lines[] = ($result->passed ? '✓ ' : '✗ ').$result->message
                .($result->measured === null ? '' : ' ('.$result->measured.')');
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLandingPages::route('/'),
            'create' => Pages\CreateLandingPage::route('/create'),
            'edit' => Pages\EditLandingPage::route('/{record}/edit'),
        ];
    }
}
