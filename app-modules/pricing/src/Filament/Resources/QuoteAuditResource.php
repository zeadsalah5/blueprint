<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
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
use Finishing\Core\ValueObjects\Money;
use Finishing\Pricing\Actions\RenderQuoteAuditPdf;
use Finishing\Pricing\Enums\AuditLocation;
use Finishing\Pricing\Enums\AuditTier;
use Finishing\Pricing\Enums\LeadTier;
use Finishing\Pricing\Enums\QuoteRisk;
use Finishing\Pricing\Enums\UnitState;
use Finishing\Pricing\Models\QuoteAudit;
use Finishing\Pricing\Support\CalculatorComparison;
use Finishing\Pricing\Support\PriceText;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Every run of the cost auditor. A customer arrives on WhatsApp quoting the
 * code, so searching it and exporting the PDF is the whole job here.
 */
class QuoteAuditResource extends Resource
{
    protected static ?string $model = QuoteAudit::class;

    protected static ?string $slug = 'quote-audits';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = 'التسعير';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'تقدير';
    }

    public static function getPluralModelLabel(): string
    {
        return 'تقديرات كاشف المقايسات';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('audit_code')->label('كود التقدير')->searchable()->copyable()->weight('bold'),
                TextColumn::make('created_at')->label('التاريخ')->dateTime('Y-m-d H:i', 'Africa/Cairo')->sortable(),
                TextColumn::make('area')->label('المساحة')->suffix(' م²')->sortable(),
                TextColumn::make('unit_state')->label('الحالة')->formatStateUsing(static fn (UnitState $state): string => $state->label('ar')),
                TextColumn::make('tier')->label('المستوى')->formatStateUsing(static fn (AuditTier $state): string => $state->label('ar')),
                TextColumn::make('location')->label('المنطقة')->placeholder('—')
                    ->formatStateUsing(static fn (AuditLocation $state): string => $state->label('ar')),
                TextColumn::make('cost_plus_total')->label('إجمالي الإشراف')->formatStateUsing(self::money(...))->sortable(),
                TextColumn::make('competitor_quote')->label('العرض المنافس')->placeholder('—')->formatStateUsing(self::money(...)),
                TextColumn::make('risk_level')->label('الخطر')->badge()->placeholder('—')
                    ->formatStateUsing(static fn (QuoteRisk $state): string => $state->label('ar'))
                    ->color(self::riskColor(...)),
                TextColumn::make('lead_tier')->label('الأهمية')->badge()
                    ->formatStateUsing(self::leadLabel(...))
                    ->color(static fn (LeadTier $state): string => $state === LeadTier::HighIntent ? 'success' : 'gray'),
                IconColumn::make('whatsapp_clicked')->label('واتساب')->boolean(),
                TextColumn::make('utm_source')->label('المصدر')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('whatsapp_clicked')->label('ضغط على واتساب'),
                SelectFilter::make('lead_tier')->label('الأهمية')
                    ->options(collect(LeadTier::cases())->mapWithKeys(static fn (LeadTier $case): array => [$case->value => self::leadLabel($case)])->all()),
                SelectFilter::make('risk_level')->label('الخطر')
                    ->options(collect(QuoteRisk::cases())->mapWithKeys(static fn (QuoteRisk $case): array => [$case->value => $case->label('ar')])->all()),
            ])
            ->recordActions([
                ViewAction::make()->slideOver(),
                Action::make('pdf')
                    ->label('تصدير PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->authorize('view')
                    ->schema([
                        TextInput::make('customer_name')->label('اسم العميل')->maxLength(120)
                            ->helperText('بيتكتب في الملف بس، ومش بيتحفظ.'),
                    ])
                    ->modalSubmitActionLabel('تنزيل')
                    ->action(static function (QuoteAudit $record, array $data): StreamedResponse {
                        $name = trim((string) ($data['customer_name'] ?? ''));

                        return response()->streamDownload(
                            static function () use ($record, $name): void {
                                echo app(RenderQuoteAuditPdf::class)->handle($record, $name === '' ? null : $name);
                            },
                            strtolower($record->audit_code).'.pdf',
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),
            ])
            ->emptyStateHeading('لسه مفيش تقديرات')
            ->emptyStateDescription('كل عملية حساب في كاشف المقايسات هتظهر هنا بكودها.');
    }

    public static function infolist(Schema $schema): Schema
    {
        $amount = static fn (string $name, string $label): TextEntry => TextEntry::make($name)->label($label)->formatStateUsing(self::money(...));
        $lines = static fn (string $name, string $label, string $list): TextEntry => TextEntry::make($name)->label($label)->listWithLineBreaks()
            ->state(static fn (QuoteAudit $record): array => array_map(
                static fn (array $item): string => __('auditor.item.'.$item['key'], [], 'ar').': '.self::money($item['amount']),
                $list === 'base' ? $record->result()->base : $record->result()->hidden,
            ));

        return $schema->columns(1)->components([
            Section::make('الشقة')->columns(3)->schema([
                TextEntry::make('audit_code')->label('كود التقدير')->copyable(),
                TextEntry::make('area')->label('المساحة')->suffix(' م²'),
                TextEntry::make('unit_state')->label('الحالة')->formatStateUsing(static fn (UnitState $state): string => $state->label('ar')),
                TextEntry::make('tier')->label('المستوى')->formatStateUsing(static fn (AuditTier $state): string => $state->label('ar')),
                TextEntry::make('rooms')->label('الغرف'),
                TextEntry::make('bathrooms')->label('الحمامات'),
                TextEntry::make('ac_units')->label('التكييفات'),
                TextEntry::make('has_elevator')->label('أسانسير')->formatStateUsing(self::yesNo(...)),
                TextEntry::make('needs_aluminum')->label('ألوميتال')->formatStateUsing(self::yesNo(...)),
            ]),
            Section::make('الأرقام')->columns(2)->schema([
                $amount('direct_cost', 'التكلفة المباشرة'),
                $amount('cost_plus_total', 'نظام الإشراف'),
                $amount('package_total', 'نظام الباقة'),
                $amount('hidden_total', 'البنود المخفية'),
                $amount('competitor_quote', 'العرض المنافس')->placeholder('—'),
                TextEntry::make('risk_level')->label('الخطر')->badge()->placeholder('—')
                    ->formatStateUsing(static fn (QuoteRisk $state): string => $state->label('ar'))
                    ->color(self::riskColor(...)),
                TextEntry::make('calculator')->label('نفس الشقة في حاسبة التكلفة')->columnSpanFull()
                    ->state(self::calculatorText(...))
                    ->helperText('الحاسبة ليها قايمة أسعار منفصلة. لو الفرق كبير عن نظام الإشراف راجع أسعار الأداتين.'),
            ]),
            Section::make('البنود')->columns(2)->schema([
                $lines('base_lines', 'البنود الأساسية', 'base'),
                $lines('hidden_lines', 'البنود المخفية', 'hidden'),
            ]),
        ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => Pages\ListQuoteAudits::route('/')];
    }

    private static function calculatorText(QuoteAudit $record): string
    {
        $estimate = app(CalculatorComparison::class)->for($record);

        return $estimate === null
            ? 'مفيش مقارنة: الحاسبة مش مسعّرة للمستوى ده، أو الشقة مش طوب أحمر.'
            : PriceText::range($estimate->totalMin, $estimate->totalMax, 'ar');
    }

    private static function money(int|string $state): string
    {
        return Money::fromPiasters((int) $state)->format();
    }

    private static function yesNo(bool $state): string
    {
        return $state ? 'نعم' : 'لا';
    }

    private static function leadLabel(LeadTier $state): string
    {
        return $state === LeadTier::HighIntent ? 'عالية' : 'عادية';
    }

    private static function riskColor(QuoteRisk $state): string
    {
        return match ($state) {
            QuoteRisk::HighRisk => 'danger',
            QuoteRisk::FairRange => 'success',
            QuoteRisk::Overpriced => 'warning',
        };
    }
}
