<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\MilestoneTrigger;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Models\ProjectPhase;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Says when a payment becomes ready to ask for. */
final class LinkMilestone implements Action
{
    public function handle(PaymentMilestone $milestone, MilestoneTrigger $trigger, ?ProjectPhase $phase = null): void
    {
        if (($trigger === MilestoneTrigger::Phase) !== ($phase !== null) || ($phase !== null && $phase->project_id !== $milestone->project_id)) {
            throw new InvalidArgumentException('A payment waits for a phase of its own project.');
        }

        DB::transaction(static function () use ($milestone, $trigger, $phase): void {
            $milestone->update(['trigger' => $trigger, 'project_phase_id' => $phase?->id]);
            ProjectLog::record($milestone->project, 'payment.linked', 'ربط دفعة بميعادها', ['payment' => $milestone->name, 'when' => $phase->name ?? $trigger->value], isPublic: false);
        });
    }
}
