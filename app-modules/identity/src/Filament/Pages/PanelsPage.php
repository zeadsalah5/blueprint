<?php

declare(strict_types=1);

namespace Finishing\Identity\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Actions\SwitchPanel;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Exceptions\PanelCannotOpen;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** The two switches: the client portal and the supervisors' app. */
class PanelsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'الإعدادات';

    protected static ?int $navigationSort = 8;

    protected static ?string $slug = 'panels';

    protected static ?string $title = 'بوابة العميل وتطبيق المشرف';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            self::card(PanelFeature::ClientPortal, 'بوابة العميل', 'العميل بيدخل برقم موبايله وكود بيوصله على الإيميل. محتاجة إيميل إرسال حقيقي شغال.', '/portal'),
            self::card(PanelFeature::FieldApp, 'تطبيق مشرف الموقع', 'المشرف بيدخل بحساب الموظفين بتاعه، ويثبّت التطبيق على الموبايل.', '/field'),
        ]);
    }

    private static function card(PanelFeature $panel, string $name, string $about, string $path): Section
    {
        return Section::make($name)->description($about)->columns(2)
            ->schema([
                TextEntry::make($panel->value)->label('الحالة')->badge()
                    ->state(static fn (): string => $panel->isOpen() ? 'مفتوحة' : 'مقفولة')
                    ->color(static fn (): string => $panel->isOpen() ? 'success' : 'gray'),
                TextEntry::make($panel->value.'-url')->label('الرابط')->state(url($path))->copyable(),
            ])
            ->footerActions([
                Action::make('switch_'.$panel->name)
                    ->label(static fn (): string => $panel->isOpen() ? 'قفل' : 'فتح')
                    ->color(static fn (): string => $panel->isOpen() ? 'danger' : 'primary')
                    ->requiresConfirmation()
                    ->action(static function () use ($panel): void {
                        try {
                            app(SwitchPanel::class)->handle($panel, ! $panel->isOpen());
                            Notification::make()->success()->title($panel->isOpen() ? 'اتفتحت' : 'اتقفلت')->send();
                        } catch (PanelCannotOpen) {
                            Notification::make()->danger()->title('مفيش إيميل إرسال شغال')
                                ->body('كود الدخول مش هيوصل للعملاء. ظبط إيميل الإرسال الأول.')->persistent()->send();
                        }
                    }),
            ]);
    }
}
