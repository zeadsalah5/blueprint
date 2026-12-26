<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Data\VisitPlan;
use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Enums\VisitStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/** Sets the visit, or moves the one already set. A paid repair gets here only after the customer has agreed to its price. */
final class ScheduleVisit implements Action
{
    public function handle(MaintenanceRequest $request, VisitPlan $plan): void
    {
        $supervisor = User::query()->where('is_active', true)->find($plan->supervisorId);

        if ($supervisor === null || ! $supervisor->hasAnyStaffRole(...StaffRole::fieldPanel())) {
            throw new AftercareRefused(AftercareProblem::NotASupervisor);
        }

        if ($plan->startsAt->isPast() || $plan->endsAt->lessThanOrEqualTo($plan->startsAt)) {
            throw new AftercareRefused(AftercareProblem::BadTime);
        }

        DB::transaction(static function () use ($request, $plan): void {
            $locked = MaintenanceRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $planned = [
                'supervisor_id' => $plan->supervisorId,
                'starts_at' => $plan->startsAt->utc(),
                'ends_at' => $plan->endsAt->utc(),
                'instructions' => blank($plan->instructions) ? null : trim((string) $plan->instructions),
            ];

            if ($locked->status === MaintenanceStatus::Scheduled) {
                $locked->visit?->update($planned);
                $news = AftercareNews::VisitMoved;
            } elseif ($locked->status === MaintenanceStatus::Ready) {
                $locked->visits()->create([...$planned, 'standing_for' => $locked->id, 'status' => VisitStatus::Scheduled]);
                $locked->update(['status' => MaintenanceStatus::Scheduled]);
                $news = AftercareNews::VisitScheduled;
            } else {
                throw new AftercareRefused($locked->status->canBePriced() ? AftercareProblem::NotApproved : AftercareProblem::NotAllowed);
            }

            AftercareLog::record($news, $locked, ['starts_at' => $planned['starts_at']->toIso8601String(), 'supervisor' => $plan->supervisorId]);
        });

        $request->refresh();
    }
}
