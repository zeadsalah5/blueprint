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
use Finishing\Core\Support\BrandPalette;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Site supervisor app. Same `web` guard as /admin, but
 * User::canAccessPanel() only lets StaffRole::fieldPanel() roles in, so a
 * supervisor never sees the admin screens and an SEO manager never sees this.
 *
 * Becomes a mobile-first PWA in phase 10.
 */
class FieldPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('field')
            ->path('field')
            ->authGuard('web')
            ->login()
            // Where a member of staff turns on two-step sign-in and keeps the
            // recovery codes.
            ->profile()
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
            ->brandName('تطبيق الموقع')
            ->discoverResources(in: app_path('Filament/Field/Resources'), for: 'App\Filament\Field\Resources')
            ->discoverPages(in: app_path('Filament/Field/Pages'), for: 'App\Filament\Field\Pages')
            ->pages([
                Dashboard::class,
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
