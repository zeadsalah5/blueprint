<?php

declare(strict_types=1);

namespace Finishing\Sales\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Sales\Actions\PublishQuotations;
use Finishing\Sales\Enums\PublishProblem;
use Finishing\Sales\Exceptions\CannotPublish;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Settings\SalesSettings;
use Finishing\Sales\Support\ContractText;
use Finishing\Sales\Support\QuotationVisibility;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** Quotation terms, the contract's wording, and the switch that lets customers in. */
class SalesSettingsPage extends SettingsPage
{
    protected static string $settings = SalesSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 9;

    protected static ?string $slug = 'sales-settings';

    /** Saved first, then published: publishing checks what was saved. */
    private bool $wantsPublic = false;

    public static function canAccess(): bool
    {
        return Auth::user()?->can('configure', Quotation::class) ?? false;
    }

    public function getTitle(): string
    {
        return 'إعدادات العروض والعقود';
    }

    public static function getNavigationLabel(): string
    {
        return 'إعدادات العروض والعقود';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('الظهور للعملاء')->schema([
                Toggle::make('is_public')
                    ->label('فتح عروض الأسعار الرقمية والتوقيع للعملاء')
                    ->helperText('محتاجة نص عقد، وجدول دفعات مجموعه 100%، وإيميل إرسال حقيقي. تقدر تجهّز العروض وهي مقفولة، بس مش هتتبعت.'),
            ]),
            Section::make('العرض')->columns(2)->schema([
                TextInput::make('validity_days')->label('مدة صلاحية العرض')->suffix('يوم')
                    ->integer()->minValue(1)->maxValue(180)->required(),
                TextInput::make('tax_rate')->label('ضريبة القيمة المضافة')->suffix('%')
                    ->regex('/^\d{1,2}(\.\d{1,2})?$/')->required()
                    ->helperText('صفر = سطر الضريبة ما يظهرش. العروض المبعوتة بتفضل على نسبتها.'),
            ]),
            Section::make('العقد')->schema([
                Repeater::make('milestones')
                    ->label('جدول الدفعات')
                    ->helperText('المجموع لازم يبقى 100%.')
                    ->columns(3)
                    ->defaultItems(0)
                    ->addActionLabel('إضافة دفعة')
                    ->schema([
                        TextInput::make('name')->label('الدفعة ومعادها')->placeholder('مثال: عند التعاقد')
                            ->required()->maxLength(160)->columnSpan(2),
                        TextInput::make('percent')->label('النسبة')->suffix('%')
                            ->regex('/^\d{1,3}(\.\d{1,2})?$/')->required(),
                    ]),
                Textarea::make('contract_body')
                    ->label('نص العقد')
                    ->rows(22)
                    ->helperText('اكتب المتغيرات زي ما هي، وهتتبدّل ببيانات كل عميل: '.implode('  ', ContractText::placeholders()).' — جدول البنود وجدول الدفعات بيتضافوا لوحدهم تحت النص.'),
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['is_public'] = app(QuotationVisibility::class)->isPublic();
        $data['tax_rate'] = self::percentText((int) $data['tax_rate']);
        $data['milestones'] = array_map(
            static fn (array $row): array => ['name' => $row['name'], 'percent' => self::percentText((int) $row['percent'])],
            (array) $data['milestones'],
        );

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->wantsPublic = (bool) $data['is_public'];

        $saved = [
            'validity_days' => (int) $data['validity_days'],
            'tax_rate' => self::basisPoints((string) $data['tax_rate']),
            'contract_body' => trim((string) ($data['contract_body'] ?? '')),
            'milestones' => array_values(array_map(
                static fn (array $row): array => ['name' => trim((string) $row['name']), 'percent' => self::basisPoints((string) $row['percent'])],
                (array) ($data['milestones'] ?? []),
            )),
        ];

        // An open feature must always have a contract behind it.
        if ($this->wantsPublic && ! (clone app(SalesSettings::class))->fill($saved)->hasContract()) {
            Notification::make()->danger()->title(PublishProblem::NoContract->message())->persistent()->send();
            $this->halt();
        }

        return $saved;
    }

    protected function afterSave(): void
    {
        try {
            app(PublishQuotations::class)->handle($this->wantsPublic);
        } catch (CannotPublish $refused) {
            Notification::make()->danger()->title('الإعدادات اتحفظت، لكن العروض لسه مقفولة.')->body($refused->problem->message())->persistent()->send();
            $this->fillForm();
        }
    }

    public function getSavedNotificationTitle(): ?string
    {
        return 'تم حفظ إعدادات العروض والعقود';
    }

    private static function basisPoints(string $percent): int
    {
        [$whole, $rest] = array_pad(explode('.', $percent, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($rest, 2, '0');
    }

    private static function percentText(int $basisPoints): string
    {
        return rtrim(rtrim(sprintf('%d.%02d', intdiv($basisPoints, 100), $basisPoints % 100), '0'), '.');
    }
}
