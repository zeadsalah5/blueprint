<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Pages;

use BackedEnum;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Aftercare\Actions\SwitchAftercare;
use Finishing\Aftercare\Enums\AftercareFeature;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Settings\AftercareSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

class AftercareSettingsPage extends SettingsPage
{
    protected static string $settings = AftercareSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 13;

    protected static ?string $slug = 'aftercare-settings';

    protected static ?string $title = 'إعدادات ما بعد التسليم';

    /** @var array<string, bool> */
    private array $wanted = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('الظهور للعملاء')->schema([
                Toggle::make('is_open')->label('العميل يشوف الضمان ويطلب صيانة من البوابة')
                    ->helperText('ومعاه إيميلات الضمان والصيانة. مش هيظهر حاجة قبل ما بوابة العميل نفسها تتفتح.'),
            ]),
            Section::make('طلب التقييم على جوجل')->schema([
                Toggle::make('asks_reviews')->label('ابعت طلب تقييم بعد التسليم')
                    ->helperText('مرة واحدة لكل مشروع، ولكل العملاء. جوجل بتمنع اختيار الراضيين بس، وبتمنع أي مقابل للتقييم.'),
                TextInput::make('review_url')->label('لينك كتابة التقييم')->url()->maxLength(500)->extraInputAttributes(['dir' => 'ltr'])
                    ->helperText('من Google Business Profile: زرار «طلب تقييمات».')
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        $host = (string) parse_url((string) $value, PHP_URL_HOST);

                        if (! str_starts_with((string) $value, 'https://') || preg_match('/(^|\.)(google\.com|g\.page|goo\.gl)$/', $host) !== 1) {
                            $fail('اللينك لازم يكون من جوجل ويبدأ بـ https.');
                        }
                    }),
                TextInput::make('review_after_days')->label('بعد التسليم بـ')->suffix('يوم')->integer()->minValue(0)->maxValue(29)->required(),
            ]),
            Section::make('الفحوصات الدورية')->description('العميل بيوصله إيميل لما ميعاد الفحص ييجي، محسوب من يوم التسليم. اكتب اللي شركتك بتقدمه فعلًا.')->schema([
                Repeater::make('checks')->hiddenLabel()->columns(3)->defaultItems(0)->addActionLabel('إضافة فحص')
                    ->schema([
                        Hidden::make('key')->default(static fn (): string => (string) Str::ulid()),
                        TextInput::make('name')->label('الفحص')->required()->maxLength(120)->columnSpan(2),
                        TextInput::make('months')->label('كل')->suffix('شهر')->integer()->minValue(1)->maxValue(120)->required(),
                    ]),
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $data + ['is_open' => AftercareFeature::Aftercare->isOn(), 'asks_reviews' => AftercareFeature::ReviewRequests->isOn()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->wanted = [AftercareFeature::Aftercare->value => (bool) $data['is_open'], AftercareFeature::ReviewRequests->value => (bool) $data['asks_reviews']];

        if ($this->wanted[AftercareFeature::ReviewRequests->value] && blank($data['review_url'])) {
            Notification::make()->danger()->title(AftercareProblem::NoReviewLink->message())->persistent()->send();
            $this->halt();
        }

        return [
            'review_url' => blank($data['review_url']) ? null : trim((string) $data['review_url']),
            'review_after_days' => (int) $data['review_after_days'],
            'checks' => array_values(array_map(static fn (array $check): array => [
                'key' => (string) ($check['key'] ?? Str::ulid()), 'name' => trim((string) $check['name']), 'months' => (int) $check['months'],
            ], $data['checks'] ?? [])),
        ];
    }

    protected function afterSave(): void
    {
        try {
            foreach (AftercareFeature::cases() as $feature) {
                app(SwitchAftercare::class)->handle($feature, $this->wanted[$feature->value] ?? false);
            }
        } catch (AftercareRefused $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();
        }
    }
}
