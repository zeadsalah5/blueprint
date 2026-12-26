<?php

declare(strict_types=1);

namespace Finishing\Crm\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Crm\Data\LeadAttribution;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Events\LeadReceived;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Crm\Support\LeadReference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Turns a submission into a lead. The one way a lead is ever created.
 *
 * Every public form funnels through here — the wizard, the short CTA form,
 * the contact page, later the calculator — so that consent, attribution,
 * assignment, the reference and the event cannot be done four slightly
 * different ways.
 *
 * The order matters and is the point:
 *
 *  1. The row is written and the reference is generated **inside** the
 *     transaction, so a reference is never issued for a lead that rolls back.
 *     A customer who is read a number down the phone must be able to quote it
 *     later.
 *  2. Assignment happens inside too, because an unassigned lead sitting in the
 *     panel for the length of a queue run is a lead nobody is watching.
 *  3. The event is dispatched **after** the commit. `generate_lead` hangs off
 *     it, which is how CLAUDE.md's rule — the analytics event fires only once
 *     the lead is saved — becomes true by construction instead of by
 *     remembering. A listener that ran inside the transaction could also read
 *     a row that is not there yet.
 *
 * Consent is recorded with the policy version it was given against, because
 * "they agreed" means nothing without "to what".
 */
final class SubmitLead implements Action
{
    public function __construct(
        private readonly AssignLead $assign,
        private readonly QuoteFormSettings $settings,
        private readonly AttachDraftFiles $attach,
    ) {}

    public function handle(
        LeadSubmission $submission,
        ?LeadAttribution $attribution = null,
        ?string $consentIp = null,
    ): Lead {
        $attribution ??= new LeadAttribution;

        [$lead, $event] = DB::transaction(function () use ($submission, $attribution, $consentIp): array {
            $lead = new Lead;

            $lead->fill(array_merge(
                $submission->toColumns(),
                $attribution->toColumns(),
            ));

            $lead->status = LeadStatus::New;
            $lead->reference = LeadReference::next();

            if ($submission->consented) {
                $lead->consented_at = now();
                $lead->consent_policy_version = $this->settings->consent_policy_version;
                $lead->consent_ip = $consentIp;
            }

            $lead->save();

            foreach ($submission->allServiceIds() as $sort => $serviceId) {
                $lead->services()->attach($serviceId, ['sort' => $sort]);
            }

            // Inside the transaction: a lead that exists and belongs to
            // nobody is a lead nobody is watching.
            $this->assign->handle($lead);

            $event = new LeadReceived(
                leadId: (int) $lead->getKey(),
                ulid: $lead->ulid,
                reference: $lead->reference,
                source: $submission->source->value,
                serviceId: $lead->service_id,
                areaId: $lead->area_id,
                assignedTo: $lead->assigned_to,
                utmSource: $lead->utm_source,
                selfService: $submission->source->isSelfService(),
            );

            activity()
                ->performedOn($lead)
                ->event($event->name())
                ->withProperties($event->payload())
                ->log('استلام طلب جديد');

            return [$lead, $event];
        });

        // After the commit: copying files cannot be rolled back, and a failure
        // here must not lose the lead.
        $this->attach->handle($lead, $submission->files);

        Event::dispatch($event);

        return $lead;
    }
}
