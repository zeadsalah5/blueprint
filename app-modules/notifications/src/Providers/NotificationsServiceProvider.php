<?php

declare(strict_types=1);

namespace Finishing\Notifications\Providers;

use Finishing\Notifications\Actions\SendCustomerMessage;
use Finishing\Notifications\Console\PruneNotificationsCommand;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Contracts\StaffAlerts;
use Finishing\Notifications\Livewire\PortalBell;
use Finishing\Notifications\Models\MessageLog;
use Finishing\Notifications\Policies\MessageLogPolicy;
use Finishing\Notifications\Support\PanelBell;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class NotificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Email and the portal. Another way out is added behind this, not in the modules.
        $this->app->bind(CustomerMessages::class, SendCustomerMessage::class);
        $this->app->bind(StaffAlerts::class, PanelBell::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([PruneNotificationsCommand::class]);
        }

        Gate::policy(MessageLog::class, MessageLogPolicy::class);
        Livewire::component('portal-bell', PortalBell::class);
    }
}
