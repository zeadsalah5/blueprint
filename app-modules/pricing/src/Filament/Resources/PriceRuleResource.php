<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Core\ValueObjects\Money;
use Finishing\Pricing\Actions\SetPrice;
use Finishing\Pricing\Data\PriceData;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Support\PriceBook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use UnitEnum;

/**
 * The price list and its history.
 *
 * There is no edit and no delete. Changing a price adds a row, so the filter
 * on this table is all the history screen there needs to be.
 */
class PriceRuleResource extends Resource
{
    protected static ?string $model = PriceRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'التسعير';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'سعر';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الأسعار';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['service', 'finishingLevel', 'author']))
            ->columns([
                TextColumn::make('service.name')->label('الخدمة')->wrap(),
                TextColumn::make('finishingLevel.name')->label('المستوى')->placeholder('كل المستويات'),
                TextColumn::make('unit')->label('الوحدة')
                    ->formatStateUsing(static fn (PriceUnit $state): string => $state->label()),
                TextColumn::make('range')->label('السعر')
                    ->state(static fn (PriceRule $record): string => self::range($record)),
                TextColumn::make('effective_from')->label('يسري من')->date('Y-m-d')->sortable()
                    ->badge()
                    ->color(static fn (PriceRule $record): string => $record->effective_from->toDateString() > PriceBook::today()
                        ? 'warning'
                        : 'gray'),
                TextColumn::make('author.name')->label('بواسطة')->placeholder('—'),
                TextColumn::make('note')->label('ملاحظة')->placeholder('—')->wrap()->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                // On by default: "what do we charge today" is the everyday
                // question, and the history is one click behind it.
                TernaryFilter::make('current')
                    ->label('العرض')
                    ->placeholder('كل السجل')
                    ->trueLabel('الأسعار السارية')
                    ->falseLabel('القديمة والمجدولة')
                    ->default(true)
                    ->queries(
                        true: static fn (Builder $query): Builder => $query->whereIn('id', self::currentIds()),
                        false: static fn (Builder $query): Builder => $query->whereNotIn('id', self::currentIds()),
                    ),
                SelectFilter::make('service_id')->label('الخدمة')->options(self::serviceOptions(...))->searchable(),
                SelectFilter::make('finishing_level_id')->label('المستوى')->options(self::levelOptions(...)),
            ])
            ->recordActions([
                Action::make('change')
                    ->label('تغيير السعر')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->authorize('create')
                    ->fillForm(static fn (PriceRule $record): array => [
                        'min_price' => $record->min_price?->toDecimalString(),
                        'max_price' => $record->max_price?->toDecimalString(),
                        'effective_from' => PriceBook::today(),
                    ])
                    ->schema(self::priceFields())
                    ->action(static fn (PriceRule $record, array $data, Action $action) => self::save($action, [
                        ...$data,
                        'service_id' => $record->service_id,
                        'finishing_level_id' => $record->finishing_level_id,
                        'unit' => $record->unit->value,
                    ])),

                Action::make('withdraw')
                    ->label('إيقاف')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->authorize('create')
                    ->requiresConfirmation()
                    ->modalDescription('السعر هيختفي من الحاسبة وصفحة الأسعار من النهارده، وهيفضل في السجل.')
                    ->visible(static fn (PriceRule $record): bool => ! $record->isWithdrawn())
                    ->action(static fn (PriceRule $record, Action $action) => self::save($action, [
                        'service_id' => $record->service_id,
                        'finishing_level_id' => $record->finishing_level_id,
                        'unit' => $record->unit->value,
                        'effective_from' => PriceBook::today(),
                    ])),
            ])
            ->emptyStateHeading('لسه مفيش أسعار')
            ->emptyStateDescription('أضف أسعار الشركة الحقيقية. من غيرها الحاسبة وصفحة الأسعار مش هيظهروا.');
    }

    public static function createAction(): Action
    {
        return Action::make('setPrice')
            ->label('سعر جديد')
            ->authorize(static fn (): bool => self::canCreate())
            ->fillForm(['unit' => PriceUnit::SquareMetre->value, 'effective_from' => PriceBook::today()])
            ->schema([
                Select::make('service_id')->label('الخدمة')->options(self::serviceOptions(...))->searchable()->required(),
                Select::make('finishing_level_id')->label('مستوى التشطيب')->options(self::levelOptions(...))
                    ->placeholder('كل المستويات')
                    ->helperText('اتركه فارغًا لو السعر واحد لكل المستويات.'),
                Select::make('unit')->label('الوحدة')->options(PriceUnit::options())->required()->native(false),
                ...self::priceFields(),
            ])
            ->action(static fn (array $data, Action $action) => self::save($action, $data));
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => Pages\ListPriceRules::route('/')];
    }

    /**
     * @return list<Component>
     */
    private static function priceFields(): array
    {
        $amount = static fn (string $name, string $label): TextInput => TextInput::make($name)
            ->label($label)
            ->required()
            ->suffix('جنيه')
            ->rules(['regex:/^\d{1,9}(\.\d{1,2})?$/'])
            ->validationMessages(['regex' => 'اكتب المبلغ بالأرقام، مثل 1250 أو 1250.50.'])
            ->extraInputAttributes(['inputmode' => 'decimal', 'dir' => 'ltr']);

        return [
            $amount('min_price', 'أقل سعر'),
            $amount('max_price', 'أعلى سعر'),
            DatePicker::make('effective_from')->label('يسري من')->required()->minDate(PriceBook::today())
                ->helperText('تاريخ قادم يعني إن السعر هيتغير لوحده في يومه.'),
            TextInput::make('note')->label('ملاحظة')->maxLength(255),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function save(Action $action, array $data): void
    {
        $piasters = static fn (mixed $value): ?int => blank($value) ? null : Money::fromString((string) $value)->piasters;

        try {
            app(SetPrice::class)->handle(new PriceData(
                serviceId: (int) $data['service_id'],
                finishingLevelId: blank($data['finishing_level_id'] ?? null) ? null : (int) $data['finishing_level_id'],
                unit: PriceUnit::from((string) $data['unit']),
                minPrice: $piasters($data['min_price'] ?? null),
                maxPrice: $piasters($data['max_price'] ?? null),
                effectiveFrom: substr((string) $data['effective_from'], 0, 10),
                note: blank($data['note'] ?? null) ? null : (string) $data['note'],
            ), Auth::id() === null ? null : (int) Auth::id());
        } catch (InvalidArgumentException) {
            Notification::make()->danger()
                ->title('راجع السعر: الأقل لازم يكون أكبر من صفر ومش أعلى من الأعلى، والتاريخ مش في الماضي.')
                ->send();

            $action->halt();
        }

        Notification::make()->success()->title('تم حفظ السعر')->send();
    }

    private static function range(PriceRule $rule): string
    {
        if ($rule->min_price === null || $rule->max_price === null) {
            return 'متوقف';
        }

        return $rule->min_price->equals($rule->max_price)
            ? $rule->min_price->format()
            : $rule->min_price->format(withCurrency: false).' – '.$rule->max_price->format();
    }

    /**
     * @return list<int>
     */
    private static function currentIds(): array
    {
        return array_values(app(PriceBook::class)->latest()->map(static fn (PriceRule $rule): int => $rule->id)->all());
    }

    /**
     * @return array<int, string>
     */
    public static function serviceOptions(): array
    {
        return Service::query()->orderBy('sort')->get()
            ->mapWithKeys(static fn (Service $service): array => [$service->id => (string) $service->getTranslation('name', 'ar')])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function levelOptions(): array
    {
        return FinishingLevel::query()->orderBy('sort')->get()
            ->mapWithKeys(static fn (FinishingLevel $level): array => [$level->id => (string) $level->getTranslation('name', 'ar')])
            ->all();
    }
}
