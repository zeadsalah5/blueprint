<?php

declare(strict_types=1);

namespace Finishing\Crm\Providers;

use Finishing\Crm\Console\PruneDraftFiles;
use Finishing\Crm\Console\SendVisitReminders;
use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Crm\Contracts\LeadEstimates;
use Finishing\Crm\Contracts\LeadQuotations;
use Finishing\Crm\Events\LeadReceived;
use Finishing\Crm\Listeners\AnswerNewLead;
use Finishing\Crm\Listeners\NotifyStaffOfLead;
use Finishing\Crm\Livewire\QuoteWizard;
use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Models\LeadNote;
use Finishing\Crm\Policies\EngineerSlotPolicy;
use Finishing\Crm\Policies\LeadNotePolicy;
use Finishing\Crm\Policies\LeadPolicy;
use Finishing\Crm\Support\NoEstimates;
use Finishing\Crm\Support\NoQuotations;
use Finishing\Crm\Support\PipelineDeals;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class CrmServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // `pricing` replaces this when it is installed.
        $this->app->bind(LeadEstimates::class, NoEstimates::class);

        // And `sales` this one.
        $this->app->bind(LeadQuotations::class, NoQuotations::class);

        // What `sales` may read and move on a lead.
        $this->app->bind(LeadDeals::class, PipelineDeals::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SendVisitReminders::class, PruneDraftFiles::class]);
        }

        // Registered by hand because the component lives in a module and
        // Livewire only auto-discovers under app/. The view stays in
        // resources/views with the rest of the public site: the class is
        // business logic, the template is part of the design system.
        Livewire::component('quote-wizard', QuoteWizard::class);

        // A sales_agent sees only their own leads. Registered here rather
        // than relying on Laravel's convention, because the model and the
        // policy live in a module and the convention looks in app/Policies.
        Gate::policy(Lead::class, LeadPolicy::class);

        // Needed as well as useful: Filament authorises `viewAny` on the
        // related model before rendering a relation manager, so without this
        // the notes panel never appeared at all.
        Gate::policy(LeadNote::class, LeadNotePolicy::class);

        Gate::policy(EngineerSlot::class, EngineerSlotPolicy::class);

        Event::listen(LeadReceived::class, NotifyStaffOfLead::class);
        Event::listen(LeadReceived::class, AnswerNewLead::class);
    }
}
