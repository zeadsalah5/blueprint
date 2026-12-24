<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Projects\Actions\OpenProject;
use Finishing\Sales\Events\ContractSigned;

/** Not queued: it is part of the signing, and takes the signature back if it fails. */
final class OpenProjectForContract
{
    public function __construct(private readonly OpenProject $open) {}

    public function handle(ContractSigned $event): void
    {
        $this->open->handle($event->contractId, $event->reference, $event->customerId, $event->areaId, $event->total);
    }
}
