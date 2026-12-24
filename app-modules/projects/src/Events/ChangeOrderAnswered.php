<?php

declare(strict_types=1);

namespace Finishing\Projects\Events;

use Finishing\Core\Events\DomainEvent;

/** The customer approved or refused. Dispatched inside the transaction, so a listener that sends anything must wait for the commit. */
final class ChangeOrderAnswered extends DomainEvent
{
    public function __construct(public readonly int $changeOrderId, public readonly string $reference)
    {
        parent::__construct();
    }

    public function name(): string
    {
        return 'change_order.answered';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['reference' => $this->reference];
    }
}
