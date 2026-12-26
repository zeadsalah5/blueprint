<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Data\VisitReport;
use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Enums\VisitStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenancePhoto;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Aftercare\Support\MaintenanceFiles;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Records what was done on a visit. If the problem is still there, the request goes back to waiting for a date. */
final class CompleteVisit implements Action
{
    public function __construct(private readonly MaintenanceFiles $files) {}

    public function handle(MaintenanceVisit $visit, User $by, VisitReport $report): void
    {
        $folder = $visit->request->ulid;
        $photos = $this->files->store($folder, $report->pictures);

        try {
            DB::transaction(static function () use ($visit, $by, $report, $photos): void {
                // The request first, as every other Action does.
                $request = MaintenanceRequest::query()->whereKey($visit->maintenance_request_id)->lockForUpdate()->firstOrFail();
                $locked = MaintenanceVisit::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->status !== VisitStatus::Scheduled) {
                    throw new AftercareRefused(AftercareProblem::VisitClosed);
                }

                $locked->update([
                    'standing_for' => null,
                    'status' => VisitStatus::Completed,
                    'client_id' => $report->clientId,
                    'note' => trim($report->note),
                    'is_solved' => $report->isSolved,
                    'completed_at' => $report->completedAt->utc(),
                    'completed_by' => $by->id,
                ]);
                $request->update($report->isSolved
                    ? ['status' => MaintenanceStatus::Done, 'solved_at' => $report->completedAt->utc()]
                    : ['status' => MaintenanceStatus::Ready]);

                foreach ($photos as $position => $photo) {
                    MaintenancePhoto::query()->create([
                        'ulid' => $photo, 'maintenance_request_id' => $request->id, 'maintenance_visit_id' => $locked->id, 'position' => $position,
                    ]);
                }

                AftercareLog::record($report->isSolved ? AftercareNews::RequestDone : AftercareNews::VisitUnsolved, $request, ['visit' => $locked->ulid], $by);
            });
        } catch (Throwable $failure) {
            $this->files->delete($folder, $photos);

            throw $failure;
        }

        $visit->refresh();
    }
}
