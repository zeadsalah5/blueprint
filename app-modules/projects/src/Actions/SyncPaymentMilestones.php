<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\MilestoneTrigger;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Models\Project;
use Finishing\Sales\Contracts\SignedContracts;
use Illuminate\Support\Facades\DB;

/** Copies the contract's payments, so each can be tied to a phase and asked for. Running it again adds only what is new. */
final class SyncPaymentMilestones implements Action
{
    public function __construct(private readonly SignedContracts $contracts) {}

    public function handle(Project $project): void
    {
        $contract = $this->contracts->find($project->contract_id);

        DB::transaction(static function () use ($project, $contract): void {
            foreach ($contract->payments ?? [] as $sort => $row) {
                PaymentMilestone::query()->firstOrCreate(['contract_payment' => $row['ulid']], [
                    'project_id' => $project->id,
                    'name' => $row['name'],
                    'amount' => $row['amount'],
                    'tax_rate' => $row['tax_rate'],
                    'is_extra' => $row['extra'],
                    // Extra work is ready once approved. When the signed payments are due is only in their names, for a person to read.
                    'trigger' => $row['extra'] ? MilestoneTrigger::AtOnce : MilestoneTrigger::Manual,
                    'sort' => $sort,
                ]);
            }
        });
    }
}
