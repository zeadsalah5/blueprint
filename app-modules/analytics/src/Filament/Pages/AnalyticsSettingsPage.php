<?php

declare(strict_types=1);

namespace Finishing\Analytics\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Analytics\Settings\AnalyticsSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Where measurement goes. Limited to the people who answer for it: a container
 * id decides whose script runs on every public page.
 */
class AnalyticsSettingsPage extends SettingsPage
{
    protected static string $settings = AnalyticsSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'الإعدادات';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'measurement';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SeoManager->value,
        ]);
    }

    public function getTitle(): string
    {
        return 'القياس والتحليلات';
    }

    public static function getNavigationLabel(): string
    {
        return 'القياس والتحليلات';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Google Tag Manager')->schema([
                TextInput::make('gtm_container_id')
                    ->label('معرّف الحاوية')
                    ->placeholder('GTM-XXXXXXX')
                    ->regex('/^GTM-[A-Z0-9]{4,12}$/')
                    ->validationMessages(['regex' => 'اكتب المعرّف كما يظهر في Google Tag Manager، مثل GTM-ABC1234.'])
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->helperText('اتركه فارغًا لإيقاف القياس تمامًا: لن يُحمَّل أي كود من جوجل.'),

                Toggle::make('track_conversions')
                    ->label('تسجيل الطلبات كتحويلات')
                    ->helperText('يرسل حدث generate_lead بعد حفظ الطلب، بدون اسم أو هاتف أو بريد.'),
            ]),
        ]);
    }

    public function getSavedNotificationTitle(): ?string
    {
        return 'تم حفظ إعدادات القياس';
    }
}
