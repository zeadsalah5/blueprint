<?php

declare(strict_types=1);

namespace Finishing\Analytics\Listeners;

use Finishing\Analytics\Settings\AnalyticsSettings;
use Finishing\Analytics\Support\Conversion;
use Finishing\Crm\Events\LeadReceived;

/**
 * Turns a committed lead into the `generate_lead` the marketing side counts.
 *
 * Hung off `LeadReceived` and nothing else. CLAUDE.md requires the event to
 * fire only after the lead is saved, and this listener cannot run before the
 * row exists — `SubmitLead` dispatches after its transaction commits. Pushing
 * from a click handler would count a conversion for every visitor who pressed
 * the button, including the ones whose submission failed validation.
 *
 * It listens for a `crm` event without importing a `crm` model, which is what
 * the event carries keys rather than objects for.
 *
 * Two things are deliberately not counted. A lead that staff typed in from a
 * phone call is not a website conversion, and counting it would inflate the
 * funnel against the traffic that earned it — `isSelfService()` on the source
 * is what decides. And nothing happens at all while `track_conversions` is
 * off, which is the owner's switch rather than a developer's.
 */
final class RecordLeadConversion
{
    public function __construct(
        private readonly AnalyticsSettings $settings,
    ) {}

    public function handle(LeadReceived $event): void
    {
        if (! $this->settings->track_conversions || ! $event->selfService) {
            return;
        }

        Conversion::flash([
            'event' => 'generate_lead',
            // The reference, not the id: it is what support would quote back,
            // and it says nothing about how many leads exist.
            'lead_reference' => $event->reference,
            'lead_source' => $event->source,
            'service_id' => $event->serviceId,
            'area_id' => $event->areaId,
            'utm_source' => $event->utmSource,
        ]);
    }
}
