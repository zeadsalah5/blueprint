<?php

declare(strict_types=1);

namespace Finishing\Projects\Events;

use Finishing\Core\Events\DomainEvent;
use Finishing\Projects\Enums\PaymentNews;

/** Dispatched inside the transaction, so a listener that sends anything must wait for the commit. */
final class PaymentChanged extends DomainEvent
{
    /** @param int $subjectId A payment for `Received`, a proof for the two about proofs, otherwise the request. */
    public function __construct(
        public readonly PaymentNews $news,
        public readonly int $requestId,
        public readonly string $reference,
        public readonly int $subjectId,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return $this->news->value;
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['reference' => $this->reference];
    }
}
