<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Finishing\Catalog\Actions\PublishArea;
use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Filament\Support\CatalogOptions;
use Finishing\Catalog\Models\Area;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\Support\Icons;
use Finishing\Seo\Filament\Support\SeoFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * The areas tree on the staff panel.
 *
 * Deliberately no third-party tree plugin (ADR 30). The hierarchy is conveyed
 * two ways instead: the name column is indented by level, and the table is
 * grouped by parent, so governorates, their cities and their districts read as
 * nested lists. Re-parenting is a plain select, which is all the editors asked
 * for.
 *
 * Activation runs through the PublishArea Action, never a toggle column: the
 * Action also switches on the ancestors, so a district can never be live under
 * an inactive city.
 */
class AreaResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'الكتالوج';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function getModelLabel(): string
    {
        return 'منطقة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'المناطق';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('الأساسيات')
                    ->columns(2)
                    ->schema([
                        Select::make('level')
                            ->label('المستوى')
                            ->options(AreaLevel::options())
                            ->default(AreaLevel::City->value)
                            ->required()
                            ->native(false),

                        Select::make('parent_id')
                            ->label('تابعة لـ')
                            ->options(fn (?Area $record): array => self::parentOptions($record))
                            ->searchable()
                            ->native(false)
                            ->helperText('اتركه فارغًا للمحافظات فقط'),

                        // One shared Latin slug for both locales (ADR 26).
                        TextInput::make('slug')
                            ->label('المسار (بحروف لاتينية)')
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true)
                            ->rules(['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
                            ->dehydrateStateUsing(static fn (?string $state): ?string => $state === null ? null : Str::slug($state)),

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
                            Textarea::make("intro.{$locale}")
                                ->label('مقدمة الصفحة')
                                ->rows(3),
                        ]),
                    ]),

                Section::make('محتوى محلي')
                    ->description('يظهر فقط في صفحة هذه المنطقة. القسم الفارغ لا يُعرض.')
                    ->schema([
                        Repeater::make('notes')
                            ->label('اعتبارات محلية')
                            ->schema([
                                TextInput::make('icon')
                                    ->label('الأيقونة')
                                    ->datalist(array_keys(Icons::all()))
                                    ->helperText('اسم من مجموعة أيقونات التصميم'),
                                LocaleTabs::make(fn (string $locale): array => [
                                    TextInput::make("title_{$locale}")
                                        ->label('العنوان')
                                        ->required(LocaleTabs::isRequired($locale))
                                        ->maxLength(120),
                                    Textarea::make("text_{$locale}")
                                        ->label('الوصف')
                                        ->rows(2),
                                ], 'area-note-locales'),
                            ])
                            ->addActionLabel('إضافة اعتبار')
                            ->reorderable()
                            ->collapsed()
                            ->itemLabel(fn (array $state): ?string => $state['title_ar'] ?? null)
                            ->helperText('اشتراطات الكمبوند، مواعيد الدخول، أي شيء يخص هذه المنطقة تحديدًا.'),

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
                                ], 'area-faq-locales'),
                            ])
                            ->addActionLabel('إضافة سؤال')
                            ->reorderable()
                            ->collapsed()
                            ->itemLabel(fn (array $state): ?string => $state['question_ar'] ?? null),
                    ]),

                Section::make('الموقع والصورة')
                    ->columns(2)
                    ->schema([
                        // Decimal strings, not floats: a float round-trip
                        // would quietly move the pin.
                        TextInput::make('latitude')
                            ->label('خط العرض')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90),

                        TextInput::make('longitude')
                            ->label('خط الطول')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180),

                        SpatieMediaLibraryFileUpload::make('cover')
                            ->label('صورة المنطقة')
                            ->collection(Area::MEDIA_COVER)
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->columnSpanFull(),
                    ]),

                SeoFields::section()->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('المنطقة')
                    // Indented by depth, which is the whole tree affordance.
                    ->formatStateUsing(static fn (mixed $state, Area $record): string => $record->indentedName('ar'))
                    ->description(static fn (Area $record): string => $record->slug)
                    ->wrap(),

                TextColumn::make('level')
                    ->label('المستوى')
                    ->badge()
                    ->formatStateUsing(static fn (AreaLevel $state): string => $state->label())
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('مُفعَّلة')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('children_count')
                    ->label('عدد التابع')
                    ->counts('children')
                    ->toggleable(),
            ])
            ->defaultGroup('parent.slug')
            ->groups([
                Group::make('parent.slug')
                    ->label('تابعة لـ')
                    ->getTitleFromRecordUsing(static fn (Area $record): string => $record->parent?->indentedName('ar') ?? 'المحافظات')
                    // Order by the parent key, not by the parent's slug: the
                    // default join ordering interleaves two parents whose
                    // children share a `sort` value, which breaks the tree
                    // reading the grouping exists for. Ascending puts NULLs —
                    // the governorates — first, on MySQL and MariaDB alike,
                    // and it is the query builder rather than raw SQL (ADR 25).
                    ->orderQueryUsing(static fn (Builder $query): Builder => $query->orderBy('parent_id')),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->filters([
                SelectFilter::make('level')
                    ->label('المستوى')
                    ->options(AreaLevel::options()),
                TernaryFilter::make('is_active')
                    ->label('مُفعَّلة'),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('تفعيل')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('تفعيل المنطقة')
                    ->modalDescription('سيتم تفعيل المنطقة وكل ما فوقها في الشجرة، وتظهر على الموقع.')
                    ->visible(static fn (Area $record): bool => ! $record->is_active)
                    ->action(static function (Area $record, PublishArea $publish): void {
                        $publish->handle($record);
                    }),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    /**
     * Candidate parents: anything that can hold a child, minus this record
     * itself, so a node cannot be made its own ancestor.
     *
     * @return array<int|string, string>
     */
    private static function parentOptions(?Area $record): array
    {
        $query = Area::query()
            ->whereIn('level', [AreaLevel::Governorate->value, AreaLevel::City->value])
            ->orderBy('level')
            ->orderBy('sort');

        if ($record instanceof Area) {
            $excluded = $record->descendants()->pluck('id')->push($record->id)->all();
            $query->whereNotIn('id', $excluded);
        }

        return CatalogOptions::flatten($query->pluck('name', 'id')->all());
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAreas::route('/'),
            'create' => Pages\CreateArea::route('/create'),
            'edit' => Pages\EditArea::route('/{record}/edit'),
        ];
    }
}
