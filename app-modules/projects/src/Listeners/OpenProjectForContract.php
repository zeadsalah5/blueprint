<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Projects\Actions\OpenProject;
use Finishing\Projects\Actions\SyncPaymentMilestones;
use Finishing\Sales\Events\ContractSigned;

/** Not queued: it is part of the signing, and takes the signature back if it fails. */
final class OpenProjectForContract
{
    public function __construct(private readonly OpenProject $open, private readonly SyncPaymentMilestones $payments) {}

    public function handle(ContractSigned $event): void
    {
        $project = $this->open->handle($event->contractId, $event->reference, $event->customerId, $event->areaId, $event->total);
        $this->payments->handle($project);
    }
}
