<?php

declare(strict_types=1);

namespace Finishing\Core\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\Settings\CompanySettings;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Company data, editable from /admin without a deploy — the first acceptance
 * criterion of this phase.
 *
 * Everything here is seeded empty and stays empty until the owner fills it in.
 * That is deliberate: CLAUDE.md forbids fake addresses and invented statistics,
 * so a blank field renders nothing rather than a placeholder that reads as a
 * fact. The verified-stats repeater says so in its helper text.
 */
class CompanySettingsPage extends SettingsPage
{
    protected static string $settings = CompanySettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'الإعدادات';

    protected static ?int $navigationSort = 1;

    /** Without this the route would be /admin/company-settings-page. */
    protected static ?string $slug = 'company';

    public static function canAccess(): bool
    {
        return Gate::allows('manage-company');
    }

    public function getTitle(): string
    {
        return 'بيانات الشركة';
    }

    public static function getNavigationLabel(): string
    {
        return 'بيانات الشركة';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('الهوية')
                    ->schema([
                        LocaleTabs::make(fn (string $locale): array => [
                            TextInput::make("name.{$locale}")
                                ->label('اسم الشركة')
                                ->required(LocaleTabs::isRequired($locale))
                                ->maxLength(160),
                            TextInput::make("legal_name.{$locale}")
                                ->label('الاسم القانوني')
                                ->maxLength(200),
                            TextInput::make("tagline.{$locale}")
                                ->label('الجملة التعريفية')
                                ->maxLength(200),
                            Textarea::make("intro.{$locale}")
                                ->label('نبذة')
                                ->rows(4),
                        ], 'identity-locales'),

                        TextInput::make('logo_path')
                            ->label('مسار الشعار')
                            ->maxLength(255)
                            ->helperText('مسار داخل storage، يُرفع في مرحلة الهوية البصرية'),
                    ]),

                Section::make('التواصل')
                    ->columns(2)
                    ->schema([
                        Repeater::make('phones')
                            ->label('أرقام الهاتف')
                            ->simple(
                                TextInput::make('phone')
                                    ->label('رقم')
                                    ->tel()
                                    ->maxLength(20)
                            )
                            ->addActionLabel('إضافة رقم')
                            ->reorderable()
                            ->helperText('الأول هو الرقم الأساسي الذي يظهر في الهيدر'),

                        Repeater::make('emails')
                            ->label('البريد الإلكتروني')
                            ->simple(
                                TextInput::make('email')
                                    ->label('بريد')
                                    ->email()
                                    ->maxLength(160)
                            )
                            ->addActionLabel('إضافة بريد'),

                        TextInput::make('whatsapp')
                            ->label('واتساب')
                            ->tel()
                            ->maxLength(20),

                        KeyValue::make('socials')
                            ->label('حسابات التواصل')
                            ->keyLabel('المنصة')
                            ->valueLabel('الرابط')
                            ->addActionLabel('إضافة حساب')
                            ->helperText('facebook, instagram, tiktok, youtube, linkedin — الحساب بدون رابط لا يُعرض'),

                        KeyValue::make('working_hours')
                            ->label('مواعيد العمل')
                            ->keyLabel('اليوم (sat..fri)')
                            ->valueLabel('من-إلى (HH:MM-HH:MM)')
                            ->addActionLabel('إضافة يوم')
                            ->helperText('اليوم غير المدرج يُعتبر مغلقًا ولا يُعرض'),
                    ]),

                Section::make('العنوان')
                    ->columns(2)
                    ->schema([
                        // Google calls a company with no visitable premises a
                        // Service Area Business and requires the address
                        // hidden, so this flag gates the whole block.
                        Toggle::make('is_service_area_business')
                            ->label('الشركة تخدم مناطق بدون مقر يزوره العملاء')
                            ->live()
                            ->columnSpanFull(),

                        TextInput::make('address_line')
                            ->label('العنوان')
                            ->maxLength(255)
                            ->disabled(static fn (Get $get): bool => (bool) $get('is_service_area_business')),

                        TextInput::make('address_district')
                            ->label('الحي')
                            ->maxLength(120)
                            ->disabled(static fn (Get $get): bool => (bool) $get('is_service_area_business')),

                        TextInput::make('address_city')
                            ->label('المدينة')
                            ->maxLength(120)
                            ->disabled(static fn (Get $get): bool => (bool) $get('is_service_area_business')),

                        TextInput::make('address_governorate')
                            ->label('المحافظة')
                            ->maxLength(120)
                            ->disabled(static fn (Get $get): bool => (bool) $get('is_service_area_business')),
                    ]),

                Section::make('الأرقام الموثّقة')
                    ->schema([
                        KeyValue::make('verified_stats')
                            ->label('الإحصائيات')
                            ->keyLabel('المفتاح')
                            ->valueLabel('الرقم')
                            ->addActionLabel('إضافة رقم')
                            ->helperText('projects_completed, years_experience, areas_covered, team_size — لا تكتب رقمًا غير موثّق. الرقم الفارغ يُخفى ولا يُختلق.'),
                    ]),
            ]);
    }

    /**
     * KeyValue hands back strings, while `verified_stats` is typed
     * `array<string, int>` and spatie/laravel-settings enforces that on save.
     * Anything blank or non-numeric is dropped rather than stored as 0: the
     * brand rule is that a stat with no value is hidden, and a 0 would render
     * as "0 مشروع".
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $stats = [];

        if (is_array($data['verified_stats'] ?? null)) {
            foreach ($data['verified_stats'] as $key => $value) {
                if (is_numeric($value) && (int) $value > 0) {
                    $stats[(string) $key] = (int) $value;
                }
            }
        }

        $data['verified_stats'] = $stats;

        return $data;
    }

    public function getSavedNotificationTitle(): ?string
    {
        return 'تم حفظ بيانات الشركة';
    }
}
