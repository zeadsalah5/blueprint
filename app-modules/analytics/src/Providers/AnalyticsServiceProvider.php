<?php

declare(strict_types=1);

namespace Finishing\Analytics\Providers;

use Finishing\Analytics\Console\PruneVisits;
use Finishing\Analytics\Listeners\RecordLeadConversion;
use Finishing\Analytics\Models\ContactClick;
use Finishing\Analytics\Models\Visit;
use Finishing\Analytics\Policies\VisitPolicy;
use Finishing\Analytics\Support\VisitLog;
use Finishing\Crm\Events\LeadReceived;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;

class AnalyticsServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // `generate_lead` hangs off the domain event, never off a click, so
        // the CLAUDE.md rule — it fires only after the lead is saved — holds
        // by construction (ADR 64).
        Event::listen(LeadReceived::class, RecordLeadConversion::class);

        Feature::define(VisitLog::FEATURE, static fn (): bool => false);
        Gate::policy(Visit::class, VisitPolicy::class);
        Gate::policy(ContactClick::class, VisitPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([PruneVisits::class]);
        }
    }
}
