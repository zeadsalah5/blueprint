<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Portal\Auth\Login;
use App\Http\Controllers\Portal\NotificationController;
use App\Http\Controllers\Portal\ProjectController;
use App\Http\Controllers\Portal\WarrantyController;
use App\Http\Middleware\EndStaleCustomerSession;
use App\Http\Middleware\RequireFeature;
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
 * Customer portal. Authenticates on the `customer` guard, which is a different
 * session and a different model from staff: a customer cannot hold a staff role
 * because roles are bound to the `web` guard.
 *
 * Sign-in is a phone number and a code sent to the customer's email. The whole
 * panel answers 404 until the owner opens it.
 */
class PortalPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('portal')
            ->path('portal')
            ->authGuard('customer')
            ->login(Login::class)
            ->colors([
                'primary' => BrandPalette::forest(),
                // Filament sets small print in shade 500, too pale to read on white.
                'gray' => [500 => BrandPalette::stone()[700]] + BrandPalette::stone(),
                'success' => Color::hex(BrandPalette::semantic()['success']),
                'warning' => Color::hex(BrandPalette::semantic()['warning']),
                'danger' => Color::hex(BrandPalette::semantic()['danger']),
                'info' => Color::hex(BrandPalette::semantic()['info']),
            ])
            ->defaultThemeMode(ThemeMode::Light)
            ->brandName('بوابة العميل')
            ->discoverResources(in: app_path('Filament/Portal/Resources'), for: 'App\Filament\Portal\Resources')
            ->discoverPages(in: app_path('Filament/Portal/Pages'), for: 'App\Filament\Portal\Pages')
            ->authenticatedRoutes(static function (): void {
                Route::get('/projects', [ProjectController::class, 'index'])->name('projects');
                Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('project');
                Route::get('/projects/{project}/{kind}.pdf', [ProjectController::class, 'document'])
                    ->whereIn('kind', ['contract', 'quotation'])->middleware('throttle:20,1')->name('document');
                Route::get('/projects/{project}/{kind}/{paper}.pdf', [ProjectController::class, 'paper'])
                    ->whereIn('kind', ['request', 'receipt'])->middleware('throttle:20,1')->name('payment-paper');
                Route::get('/projects/{project}/warranty/{warranty}.pdf', WarrantyController::class)->middleware('throttle:20,1')->name('warranty');
                Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
                Route::get('/notifications/settings', [NotificationController::class, 'settings'])->name('notification-settings');
                Route::post('/notifications/settings', [NotificationController::class, 'save'])->middleware('throttle:20,1')->name('notification-settings.save');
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
            ->middleware([
                RequireFeature::class.':'.PanelFeature::ClientPortal->value,
                EndStaleCustomerSession::class,
            ], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
