<?php

declare(strict_types=1);

namespace Finishing\Sales\Events;

use Finishing\Core\Events\DomainEvent;

/** Dispatched inside the approval's transaction. */
final class ContractExtended extends DomainEvent
{
    public function __construct(
        public readonly int $contractId,
        public readonly string $reference,
        public readonly string $addendum,
        public readonly int $amount,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'contract.extended';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['reference' => $this->reference, 'addendum' => $this->addendum, 'amount' => $this->amount];
    }
}
