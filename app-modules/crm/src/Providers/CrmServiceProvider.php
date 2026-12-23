<?php

declare(strict_types=1);

namespace Finishing\Crm\Providers;

use Finishing\Crm\Livewire\QuoteWizard;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class CrmServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Registered by hand because the component lives in a module and
        // Livewire only auto-discovers under app/. The view stays in
        // resources/views with the rest of the public site: the class is
        // business logic, the template is part of the design system.
        Livewire::component('quote-wizard', QuoteWizard::class);
    }
}
