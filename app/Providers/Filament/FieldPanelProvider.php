<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Http\Controllers\Field\FieldAppController;
use App\Http\Middleware\RequireFeature;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Core\Support\BrandPalette;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Site supervisor app. Same `web` guard as /admin, but
 * User::canAccessPanel() only lets StaffRole::fieldPanel() roles in, so a
 * supervisor never sees the admin screens and an SEO manager never sees this.
 *
 * Filament does the sign-in and the profile. The app itself is one page that
 * works with no connection, which a Livewire screen cannot do. The whole panel
 * answers 404 until the owner opens it.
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
            // Outside sign-in: the browser asks for both before anyone has.
            ->routes(static function (): void {
                Route::get('/sw.js', [FieldAppController::class, 'worker'])->name('worker');
                Route::get('/manifest.webmanifest', [FieldAppController::class, 'manifest'])->name('manifest');
            })
            ->authenticatedRoutes(static function (): void {
                Route::get('/app', [FieldAppController::class, 'app'])->name('app');
                Route::get('/data', [FieldAppController::class, 'data'])->name('data');
                Route::post('/sync', [FieldAppController::class, 'sync'])->middleware('throttle:240,1')->name('sync');
            })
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
            ->middleware([RequireFeature::class.':'.PanelFeature::FieldApp->value], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
