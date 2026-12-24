<?php

declare(strict_types=1);

namespace Finishing\Sales\Events;

use Finishing\Core\Events\DomainEvent;

/** Dispatched inside the signing transaction. A listener that sends anything must wait for the commit. */
final class ContractSigned extends DomainEvent
{
    public function __construct(
        public readonly int $contractId,
        public readonly string $reference,
        public readonly int $customerId,
        public readonly ?int $areaId,
        public readonly int $total,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'contract.signed';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['reference' => $this->reference, 'customer' => $this->customerId, 'total' => $this->total];
    }
}
