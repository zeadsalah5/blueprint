<?php

declare(strict_types=1);

namespace Finishing\Pricing\Events;

use Finishing\Core\Events\DomainEvent;

/** A visitor ran the cost auditor. Nobody has been identified yet. */
final class QuoteAuditSaved extends DomainEvent
{
    public function __construct(
        public readonly int $quoteAuditId,
        public readonly string $auditCode,
        public readonly int $costPlusTotal,
        public readonly int $hiddenTotal,
        public readonly string $leadTier,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'pricing.quote_audit_saved';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'quote_audit_id' => $this->quoteAuditId,
            'audit_code' => $this->auditCode,
            'cost_plus_total' => $this->costPlusTotal,
            'hidden_total' => $this->hiddenTotal,
            'lead_tier' => $this->leadTier,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
