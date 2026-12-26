<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Actions\SwitchPayments;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Settings\PaymentSettings;
use Finishing\Projects\Support\CustomerPayments;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** Where customers send money. Administrators only: whoever changes an account number here changes where it lands. */
class PaymentSettingsPage extends SettingsPage
{
    protected static string $settings = PaymentSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'payment-settings';

    protected static ?string $title = 'إعدادات الدفعات';

    private bool $wantsOpen = false;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin);
    }

    public function form(Schema $schema): Schema
    {
        $line = static fn (string $name, string $label): TextInput => TextInput::make($name)->label($label)->maxLength(120)->extraInputAttributes(['dir' => 'auto']);

        return $schema->columns(1)->components([
            Section::make('الظهور للعملاء')->schema([
                Toggle::make('is_open')->label('العميل يشوف الدفعات ويبعت صورة التحويل من البوابة')
                    ->helperText('محتاج بيانات دفع مكتوبة تحت. ومش هيظهر حاجة قبل ما بوابة العميل نفسها تتفتح. التسجيل من الإدارة شغال في الحالتين.'),
            ]),
            Section::make('المهلة')->schema([
                TextInput::make('due_days')->label('مهلة الدفع بعد إصدار المطالبة')->suffix('يوم')->integer()->minValue(0)->maxValue(90)->required()
                    ->helperText('المطالبات اللي صدرت بتفضل على ميعادها.'),
            ]),
            Section::make('العميل يدفع فين')->columns(2)->schema([
                $line('bank_name', 'البنك'),
                $line('account_name', 'اسم صاحب الحساب'),
                $line('account_number', 'رقم الحساب'),
                $line('iban', 'IBAN'),
                $line('instapay', 'عنوان InstaPay'),
                $line('tax_number', 'رقم التسجيل الضريبي')->helperText('لو فاضي، مش هيظهر على المطالبة.'),
                Textarea::make('instructions')->label('تعليمات تانية')->rows(3)->maxLength(600)->columnSpanFull()
                    ->helperText('مثلًا: مكان الدفع كاش ومواعيده.'),
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $data + ['is_open' => CustomerPayments::isSwitchedOn()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->wantsOpen = (bool) $data['is_open'];
        unset($data['is_open']);
        $data = array_map(static fn (mixed $value): mixed => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $data);
        $data['due_days'] = (int) $data['due_days'];

        // Open to customers, there must always be somewhere to send the money.
        if ($this->wantsOpen && ! (clone app(PaymentSettings::class))->fill($data)->canBePaid()) {
            Notification::make()->danger()->title((string) __('portal.problem.no_way_to_pay'))->persistent()->send();
            $this->halt();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        try {
            app(SwitchPayments::class)->handle($this->wantsOpen);
        } catch (ProjectRefused $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();
        }
    }
}
