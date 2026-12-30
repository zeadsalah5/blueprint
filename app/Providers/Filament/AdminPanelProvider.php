<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Finishing\Core\Support\BrandPalette;
use Finishing\Crm\Filament\Widgets\LeadBreakdownWidget;
use Finishing\Crm\Filament\Widgets\LeadFunnelWidget;
use Finishing\Projects\Filament\Dues\OwedWidget;
use Finishing\Projects\Filament\Dues\ProofsWidget;
use Finishing\Projects\Filament\Dues\ReadyWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Staff panel. Authenticates on the `web` guard; which roles may enter is
 * decided by User::canAccessPanel(), and each resource is still gated by its
 * own policy.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->login()
            // Where a member of staff turns on two-step sign-in and keeps the
            // recovery codes.
            ->profile()
            // New leads. It polls, like everything here (ADR 21).
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->multiFactorAuthentication(
                AppAuthentication::make()->recoverable()->brandName('منصة التشطيبات'),
                isRequired: (bool) config('security.require_staff_2fa'),
            )
            ->colors([
                'primary' => BrandPalette::forest(),
                'gray' => BrandPalette::stone(),
                'success' => Color::hex(BrandPalette::semantic()['success']),
                'warning' => Color::hex(BrandPalette::semantic()['warning']),
                'danger' => Color::hex(BrandPalette::semantic()['danger']),
                'info' => Color::hex(BrandPalette::semantic()['info']),
            ])
            ->defaultThemeMode(ThemeMode::Light)
            ->brandName('منصة التشطيبات')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            // Modules own their own admin screens, so the panel discovers each
            // module's Filament directory rather than every resource living in
            // app/ (ADR 31). A module with no Filament folder is skipped.
            ->discoverResources(in: base_path('app-modules/catalog/src/Filament/Resources'), for: 'Finishing\Catalog\Filament\Resources')
            ->discoverPages(in: base_path('app-modules/core/src/Filament/Pages'), for: 'Finishing\Core\Filament\Pages')
            ->discoverResources(in: base_path('app-modules/content/src/Filament/Resources'), for: 'Finishing\Content\Filament\Resources')
            ->discoverResources(in: base_path('app-modules/portfolio/src/Filament/Resources'), for: 'Finishing\Portfolio\Filament\Resources')
            ->discoverResources(in: base_path('app-modules/seo/src/Filament/Resources'), for: 'Finishing\Seo\Filament\Resources')
            ->discoverResources(in: base_path('app-modules/crm/src/Filament/Resources'), for: 'Finishing\Crm\Filament\Resources')
            ->discoverResources(in: base_path('app-modules/pricing/src/Filament/Resources'), for: 'Finishing\Pricing\Filament\Resources')
            ->discoverPages(in: base_path('app-modules/seo/src/Filament/Pages'), for: 'Finishing\Seo\Filament\Pages')
            ->discoverPages(in: base_path('app-modules/crm/src/Filament/Pages'), for: 'Finishing\Crm\Filament\Pages')
            ->discoverResources(in: base_path('app-modules/analytics/src/Filament/Resources'), for: 'Finishing\Analytics\Filament\Resources')
            ->discoverPages(in: base_path('app-modules/analytics/src/Filament/Pages'), for: 'Finishing\Analytics\Filament\Pages')
            ->discoverPages(in: base_path('app-modules/pricing/src/Filament/Pages'), for: 'Finishing\Pricing\Filament\Pages')
            ->discoverPages(in: base_path('app-modules/identity/src/Filament/Pages'), for: 'Finishing\Identity\Filament\Pages')
            ->discoverPages(in: base_path('app-modules/sales/src/Filament/Pages'), for: 'Finishing\Sales\Filament\Pages')
            ->discoverResources(in: base_path('app-modules/sales/src/Filament/Resources'), for: 'Finishing\Sales\Filament\Resources')
            ->discoverResources(in: base_path('app-modules/projects/src/Filament/Resources'), for: 'Finishing\Projects\Filament\Resources')
            ->discoverPages(in: base_path('app-modules/projects/src/Filament/Pages'), for: 'Finishing\Projects\Filament\Pages')
            ->discoverResources(in: base_path('app-modules/aftercare/src/Filament/Resources'), for: 'Finishing\Aftercare\Filament\Resources')
            ->discoverPages(in: base_path('app-modules/aftercare/src/Filament/Pages'), for: 'Finishing\Aftercare\Filament\Pages')
            ->discoverResources(in: base_path('app-modules/notifications/src/Filament/Resources'), for: 'Finishing\Notifications\Filament\Resources')
            ->discoverPages(in: base_path('app-modules/notifications/src/Filament/Pages'), for: 'Finishing\Notifications\Filament\Pages')
            // The dues page's own tables. As widgets of the panel they would land on the dashboard too.
            ->livewireComponents([ProofsWidget::class, ReadyWidget::class, OwedWidget::class])
            ->navigationGroups([
                'الكتالوج',
                'المحتوى',
                'الخامات',
                'التسعير',
                'تحسين محركات البحث',
                'التحليلات',
                'الإعدادات',
            ])
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                LeadFunnelWidget::class,
                LeadBreakdownWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
