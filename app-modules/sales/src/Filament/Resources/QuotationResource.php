<?php

declare(strict_types=1);

namespace Finishing\Sales\Filament\Resources;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Material;
use Finishing\Catalog\Models\Service;
use Finishing\Core\ValueObjects\Money;
use Finishing\Identity\Models\User;
use Finishing\Pricing\Contracts\GuidePrices;
use Finishing\Sales\Data\QuotedUnit;
use Finishing\Sales\Enums\QuotationStatus;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Support\Quantity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class QuotationResource extends Resource
{
    private const string PRICE = '/^\d{1,9}(\.\d{1,2})?$/';

    protected static ?string $model = Quotation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getModelLabel(): string
    {
        return 'عرض سعر';
    }

    public static function getPluralModelLabel(): string
    {
        return 'عروض الأسعار';
    }

    /**
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user instanceof User) {
            Quotation::narrow($query, $user);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('العميل والحالة')->columns(4)->schema([
                TextEntry::make('customer')->label('العميل')
                    ->state(static fn (?Quotation $record): ?string => $record?->customer_name),
                TextEntry::make('phone')->label('الموبايل')->state(static fn (?Quotation $record): ?string => $record?->customer_phone)->copyable(),
                TextEntry::make('state')->label('الحالة')->badge()
                    ->state(static fn (?Quotation $record): ?string => $record?->status->label())
                    ->color(static fn (?Quotation $record): string => $record?->status->color() ?? 'gray'),
                TextEntry::make('opened')->label('فتح العميل للعرض')->state(self::openedText(...)),
                TextEntry::make('answer')->label('رد العميل')->columnSpanFull()
                    ->state(static fn (?Quotation $record): ?string => $record?->sentVersion()?->response?->message)
                    ->visible(static fn (?Quotation $record): bool => filled($record?->sentVersion()?->response?->message)),
                TextInput::make('customer_email')->label('إيميل العميل')->email()->maxLength(255)->columnSpan(2)
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->helperText('مطلوب قبل الإرسال: كود توقيع العقد بيوصل عليه.'),
                TextEntry::make('totals')->label('إجمالي آخر حفظ')->columnSpan(2)
                    ->state(static fn (?Quotation $record): string => Money::fromPiasters($record?->latestVersion->total ?? 0)->format()),
            ]),
            Section::make('الوحدة')->description('للإدارة بس، العميل مش بيشوفها. لو العميل وافق على العرض، بيدخل في حساب مؤشر أسعار المتر.')->columns(3)->schema([
                Toggle::make('is_whole_unit')->label('تشطيب وحدة كاملة')->live()->inline(false)
                    ->helperText('سيبه مقفول لو العرض لجزء من الشغل، زي دهانات بس.'),
                TextInput::make('size_sqm')->label('مساحة التشطيب')->suffix('م²')->integer()->minValue(QuotedUnit::SMALLEST)->maxValue(QuotedUnit::LARGEST)
                    ->required(static fn (Get $get): bool => (bool) $get('is_whole_unit'))->helperText('من المعاينة، مش اللي العميل كتبه.'),
                Select::make('finishing_level_id')->label('مستوى التشطيب')->options(self::levelOptions(...))->native(false)
                    ->required(static fn (Get $get): bool => (bool) $get('is_whole_unit')),
            ]),
            Repeater::make('sections')
                ->label('أقسام العرض')
                ->helperText('قسم لكل غرفة أو مرحلة، وتحته بنوده.')
                ->defaultItems(0)
                ->collapsible()
                ->cloneable()
                ->addActionLabel('إضافة قسم')
                ->itemLabel(static fn (array $state): ?string => $state['name'] ?? null)
                ->schema([
                    TextInput::make('name')->label('اسم القسم')->placeholder('مثال: الريسبشن')->required()->maxLength(160)->live(onBlur: true),
                    self::itemsRepeater(),
                ]),
            Textarea::make('note')->label('ملاحظات تظهر للعميل')->rows(3)->maxLength(2000),
        ]);
    }

    private static function itemsRepeater(): Repeater
    {
        return Repeater::make('items')
            ->label('البنود')
            ->defaultItems(1)
            ->minItems(1)
            ->collapsible()
            ->cloneable()
            ->columns(4)
            ->addActionLabel('إضافة بند')
            ->itemLabel(static fn (array $state): ?string => $state['name'] ?? null)
            ->schema([
                Select::make('service_id')->label('الخدمة')->options(self::serviceOptions(...))
                    ->searchable()->live()->columnSpan(2)
                    ->afterStateUpdated(static function (mixed $state, Get $get, Set $set): void {
                        if (filled($state) && blank($get('name'))) {
                            $set('name', self::serviceOptions()[(int) $state] ?? null);
                        }
                    }),
                Select::make('finishing_level_id')->label('المستوى')->options(self::levelOptions(...))->live()->native(false)->columnSpan(2),
                TextInput::make('name')->label('وصف البند للعميل')->required()->maxLength(200)->columnSpan(2),
                TextInput::make('quantity')->label('الكمية')->required()->regex(Quantity::PATTERN)->extraInputAttributes(['inputmode' => 'decimal']),
                Select::make('unit')->label('الوحدة')->options(PriceUnit::options())->default(PriceUnit::SquareMetre->value)
                    ->required()->native(false)->live(),
                Repeater::make('options')
                    ->label('الخامة والسعر')
                    ->helperText(self::guideText(...))
                    ->defaultItems(1)
                    ->minItems(1)
                    ->maxItems(6)
                    ->columns(3)
                    ->columnSpanFull()
                    ->addActionLabel('إضافة بديل يختار منه العميل')
                    ->schema([
                        Select::make('material_id')->label('من الخامات المسجلة')->options(self::materialOptions(...))
                            ->searchable()->live()
                            ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                $material = blank($state) ? null : Material::query()->find((int) $state);

                                if ($material instanceof Material) {
                                    $set('name', $material->getTranslation('name', 'ar'));

                                    if ($material->price instanceof Money) {
                                        $set('unit_price', $material->price->toDecimalString());
                                    }
                                }
                            }),
                        TextInput::make('name')->label('اسم الخامة')->required()->maxLength(200),
                        TextInput::make('unit_price')->label('سعر الوحدة')->suffix('ج.م')->required()
                            ->regex(self::PRICE)->extraInputAttributes(['inputmode' => 'decimal']),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('latestVersion'))
            ->columns([
                TextColumn::make('reference')->label('رقم العرض')->searchable()->copyable()->weight('bold'),
                TextColumn::make('customer_name')->label('العميل')->searchable(),
                TextColumn::make('lead_reference')->label('الطلب')->searchable(),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(static fn (QuotationStatus $state): string => $state->label())
                    ->color(static fn (QuotationStatus $state): string => $state->color()),
                TextColumn::make('latestVersion.number')->label('النسخة'),
                TextColumn::make('latestVersion.total')->label('الإجمالي')
                    ->formatStateUsing(static fn (int $state): string => Money::fromPiasters($state)->format()),
                TextColumn::make('latestVersion.expires_at')->label('صالح لحد')->date('Y-m-d', 'Africa/Cairo')->placeholder('—'),
                TextColumn::make('created_at')->label('اتعمل')->dateTime('Y-m-d', 'Africa/Cairo')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([SelectFilter::make('status')->label('الحالة')->options(QuotationStatus::options())])
            ->recordActions([EditAction::make()->label('فتح')])
            ->emptyStateHeading('لسه مفيش عروض أسعار')
            ->emptyStateDescription('العرض بيتعمل من صفحة الطلب بعد حجز المعاينة.');
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuotations::route('/'),
            'edit' => Pages\EditQuotation::route('/{record}/edit'),
        ];
    }

    private static function openedText(?Quotation $record): string
    {
        $version = $record?->sentVersion();

        if (! $version instanceof QuotationVersion) {
            return 'لسه ما اتبعتش';
        }

        $opens = $version->views()->count();

        return $opens === 0
            ? 'لسه ما اتفتحش'
            : $opens.' مرة · '.intdiv((int) $version->views()->sum('seconds') + 59, 60).' دقيقة';
    }

    /** The price list's figure, to compare with. What is quoted is what staff type. */
    private static function guideText(Get $get): string
    {
        $service = $get('service_id');
        $unit = $get('unit');
        $unit = $unit instanceof PriceUnit ? $unit : PriceUnit::tryFrom((string) $unit);

        if (blank($service) || $unit === null) {
            return 'أول خامة هي اللي بتظهر للعميل مختارة.';
        }

        $level = $get('finishing_level_id');
        $guide = app(GuidePrices::class)->for((int) $service, blank($level) ? null : (int) $level, $unit);

        return $guide === null
            ? 'الخدمة دي مالهاش سعر مسجّل بالوحدة دي. أول خامة هي اللي بتظهر للعميل مختارة.'
            : 'السعر المسجّل: '.Money::fromPiasters($guide['min'])->format(withCurrency: false).' – '.Money::fromPiasters($guide['max'])->format().' لكل '.$unit->label().'.';
    }

    /**
     * @return array<int, string>
     */
    private static function serviceOptions(): array
    {
        return once(static fn (): array => Service::query()->orderBy('sort')->get()
            ->mapWithKeys(static fn (Service $service): array => [$service->id => (string) $service->getTranslation('name', 'ar')])->all());
    }

    /**
     * @return array<int, string>
     */
    private static function levelOptions(): array
    {
        return once(static fn (): array => FinishingLevel::query()->orderBy('sort')->get()
            ->mapWithKeys(static fn (FinishingLevel $level): array => [$level->id => (string) $level->getTranslation('name', 'ar')])->all());
    }

    /**
     * @return array<int, string>
     */
    private static function materialOptions(): array
    {
        return once(static fn (): array => Material::query()->orderBy('sort')->get()
            ->mapWithKeys(static fn (Material $material): array => [$material->id => (string) $material->getTranslation('name', 'ar')])->all());
    }
}
