<?php

declare(strict_types=1);

namespace Finishing\Crm\Events;

use Finishing\Core\Events\DomainEvent;

/**
 * Fired when a lead moves along the pipeline.
 *
 * Carries where it came from as well as where it went, because the useful
 * questions are about the move and not the destination: how long a lead sits
 * in "contacted", which status loses the most work, whether anything skips
 * the visit. A payload with only the new status could answer none of them.
 *
 * The reason is included when there is one, so the activity log reads as a
 * sentence rather than needing the row beside it.
 */
final class LeadStatusChanged extends DomainEvent
{
    public function __construct(
        public readonly int $leadId,
        public readonly string $ulid,
        public readonly string $reference,
        public readonly string $from,
        public readonly string $to,
        public readonly ?string $reason = null,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'lead.status_changed';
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
            'from' => $this->from,
            'to' => $this->to,
            'reason' => $this->reason,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
