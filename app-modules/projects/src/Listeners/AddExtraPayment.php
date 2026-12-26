<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Projects\Actions\SyncPaymentMilestones;
use Finishing\Projects\Models\Project;
use Finishing\Sales\Events\ContractExtended;

/** Not queued: approved work and the payment for it arrive together or not at all. */
final class AddExtraPayment
{
    public function __construct(private readonly SyncPaymentMilestones $sync) {}

    public function handle(ContractExtended $event): void
    {
        $project = Project::query()->where('contract_id', $event->contractId)->first();

        if ($project !== null) {
            $this->sync->handle($project);
        }
    }
}
