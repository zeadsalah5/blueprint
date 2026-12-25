<?php

declare(strict_types=1);

namespace Finishing\Identity\Providers;

use Finishing\Identity\Console\AddStaff;
use Finishing\Identity\Console\ResetTwoFactor;
use Finishing\Identity\Contracts\CustomerCodeSender;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\User;
use Finishing\Identity\Support\CustomerSession;
use Finishing\Identity\Support\EmailCodeSender;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/identity.php', 'identity');

        $this->app->bind(CustomerCodeSender::class, EmailCodeSender::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([AddStaff::class, ResetTwoFactor::class]);
        }

        // "Remember me" signs in without the page, and has to be marked too.
        Event::listen(Login::class, static function (Login $event): void {
            if ($event->user instanceof Customer) {
                CustomerSession::start($event->user);
            }
        });

        // Settings pages have no model to hang a policy on. Named here so
        // `core` can ask without importing this module, which imports it.
        Gate::define('manage-company', static fn (User $user): bool => $user->hasAnyStaffRole(
            StaffRole::SuperAdmin, StaffRole::Admin,
        ));
        Gate::define('manage-homepage', static fn (User $user): bool => $user->hasAnyStaffRole(
            StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::SeoManager, StaffRole::ContentEditor,
        ));
        Gate::define('manage-crawlers', static fn (User $user): bool => $user->hasAnyStaffRole(
            StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::SeoManager,
        ));
    }
}
