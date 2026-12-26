<?php

declare(strict_types=1);

namespace Finishing\Sales\Events;

use Finishing\Core\Events\DomainEvent;

/** The customer opened this version for the first time. */
final class QuotationOpened extends DomainEvent
{
    public function __construct(public readonly int $quotationId, public readonly string $reference, public readonly int $version)
    {
        parent::__construct();
    }

    public function name(): string
    {
        return 'quotation.opened';
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return ['reference' => $this->reference, 'version' => $this->version];
    }
}
