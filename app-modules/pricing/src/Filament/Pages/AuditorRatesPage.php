<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Finishing\Core\ValueObjects\Money;
use Finishing\Pricing\Actions\PublishCostAuditor;
use Finishing\Pricing\Actions\UpdateAuditorRates;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Settings\AuditorSettings;
use Finishing\Pricing\Support\AuditorRateBook;
use Finishing\Pricing\Support\AuditorRates;
use Finishing\Pricing\Support\AuditorVisibility;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use UnitEnum;

/**
 * The cost auditor's switch and its rates.
 *
 * Pounds and percentages are typed the same way, and both are stored times a
 * hundred: piasters for one, basis points for the other.
 */
class AuditorRatesPage extends SettingsPage
{
    protected static string $settings = AuditorSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'التسعير';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'auditor-rates';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', PriceRule::class) ?? false;
    }

    public function getTitle(): string
    {
        return 'أسعار الكاشف';
    }

    public static function getNavigationLabel(): string
    {
        return 'أسعار الكاشف';
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (AuditorRates::GROUPS as $heading => $fields) {
            $sections[] = Section::make($heading)->columns(2)->collapsible()->schema(array_map(
                static fn (string $key, string $label): TextInput => TextInput::make('rates.'.$key)
                    ->label($label)
                    ->required()
                    ->suffix(AuditorRates::isRatio($key) ? '%' : 'جنيه')
                    ->rules(['regex:/^\d{1,7}(\.\d{1,2})?$/'])
                    ->validationMessages(['regex' => 'اكتب رقم، مثل 620 أو 15.5.'])
                    ->extraInputAttributes(['inputmode' => 'decimal', 'dir' => 'ltr']),
                array_keys($fields),
                $fields,
            ));
        }

        return $schema->columns(1)->components([
            Section::make('الظهور للزوار')->schema([
                Toggle::make('is_public')
                    ->label('إظهار كاشف المقايسات للزوار')
                    ->helperText('محتاج رقم واتساب في إعدادات الشركة. زرار الصفحة بيوعد العميل بمراجعة مقايسته مجانًا خلال 24 ساعة. وهي مخفية تقدر تراجعها بنفسك: '.lroute('auditor')),
            ]),
            ...$sections,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            'is_public' => app(AuditorVisibility::class)->isPublic(),
            'rates' => array_map(
                static fn (int $value): string => Money::fromPiasters($value)->toDecimalString(),
                app(AuditorRateBook::class)->current()->values,
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $values = array_map(
            static fn (mixed $value): int => Money::fromString((string) $value)->piasters,
            (array) $data['rates'],
        );

        try {
            $rates = app(UpdateAuditorRates::class)->handle($values);
        } catch (InvalidArgumentException) {
            Notification::make()->danger()->title('راجع النسب: المدى لازم أقل من 100%، وحد الخطر أقل من حد السعر المرتفع.')->send();

            throw new Halt;
        }

        try {
            app(PublishCostAuditor::class)->handle((bool) $data['is_public']);
        } catch (InvalidArgumentException) {
            Notification::make()->danger()->title('الأسعار اتحفظت، لكن الكاشف لسه مخفي: أضف رقم واتساب في إعدادات الشركة الأول.')->send();

            throw new Halt;
        }

        return ['rates' => $rates->values, 'last_updated' => $rates->lastUpdated];
    }

    public function getSavedNotificationTitle(): ?string
    {
        return 'تم حفظ أسعار الكاشف';
    }
}
