<?php

declare(strict_types=1);

namespace Finishing\Crm\Events;

use Finishing\Core\Events\DomainEvent;

/**
 * Fired once a lead row is committed.
 *
 * Dispatched **after** the transaction, never inside it, for the same reason
 * `ContentPublished` is: the notifier and the analytics listener would
 * otherwise read a row that is not there yet, and on this host the queue is
 * drained by cron (ADR 20) so a job can start moments later.
 *
 * It carries keys and coarse attribution, not the lead object and not the
 * contact details. The payload lands in the activity log, which more people
 * read than the lead itself, and a phone number does not need to be in both.
 *
 * `generate_lead` in GA4 hangs off this event rather than off the form, which
 * is what makes the CLAUDE.md rule — the event fires only after the lead is
 * saved — true by construction rather than by remembering.
 */
final class LeadReceived extends DomainEvent
{
    public function __construct(
        public readonly int $leadId,
        public readonly string $ulid,
        public readonly string $reference,
        /** LeadSource value, e.g. quote, contact. */
        public readonly string $source,
        public readonly ?int $serviceId = null,
        public readonly ?int $areaId = null,
        public readonly ?int $assignedTo = null,
        public readonly ?string $utmSource = null,
        /** Whether a visitor submitted this themselves, or staff typed it in. */
        public readonly bool $selfService = true,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'lead.received';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'lead_id' => $this->leadId,
            'ulid' => $this->ulid,
            'reference' => $this->reference,
            'source' => $this->source,
            'service_id' => $this->serviceId,
            'area_id' => $this->areaId,
            'assigned_to' => $this->assignedTo,
            'utm_source' => $this->utmSource,
            'self_service' => $this->selfService,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
