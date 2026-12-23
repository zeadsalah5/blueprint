<?php

declare(strict_types=1);

namespace Finishing\Analytics\Providers;

use Finishing\Analytics\Listeners\RecordLeadConversion;
use Finishing\Crm\Events\LeadReceived;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AnalyticsServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // `generate_lead` hangs off the domain event, never off a click, so
        // the CLAUDE.md rule — it fires only after the lead is saved — holds
        // by construction (ADR 64).
        Event::listen(LeadReceived::class, RecordLeadConversion::class);
    }
}
