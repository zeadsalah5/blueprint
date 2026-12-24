<?php

declare(strict_types=1);

namespace Finishing\Sales\Events;

use Finishing\Core\Events\DomainEvent;

final class QuotationAnswered extends DomainEvent
{
    public function __construct(
        public readonly int $quotationId,
        public readonly string $reference,
        public readonly int $version,
        public readonly string $kind,
        public readonly int $total,
        public readonly ?string $message,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'quotation.'.$this->kind;
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['reference' => $this->reference, 'version' => $this->version, 'total' => $this->total, 'message' => $this->message];
    }
}
