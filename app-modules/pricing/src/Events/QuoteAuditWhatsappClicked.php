<?php

declare(strict_types=1);

namespace Finishing\Pricing\Events;

use Finishing\Core\Events\DomainEvent;

/** A visitor opened WhatsApp from their audit. */
final class QuoteAuditWhatsappClicked extends DomainEvent
{
    public function __construct(
        public readonly int $quoteAuditId,
        public readonly string $auditCode,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'pricing.quote_audit_whatsapp_clicked';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'quote_audit_id' => $this->quoteAuditId,
            'audit_code' => $this->auditCode,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
