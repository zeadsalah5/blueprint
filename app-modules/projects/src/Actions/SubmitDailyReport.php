<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Carbon\CarbonInterface;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\User;
use Finishing\Projects\Models\DailyReport;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Keeps what a supervisor wrote about the day, and moves the phases on. */
final class SubmitDailyReport implements Action
{
    public function __construct(private readonly UpdatePhase $updatePhase) {}

    /**
     * @param  array<string, int>  $progress  Phase ulid => percentage, only those that moved.
     */
    public function handle(Project $project, User $user, string $clientId, ?string $note, array $progress, CarbonInterface $at): DailyReport
    {
        return DB::transaction(function () use ($project, $user, $clientId, $note, $progress, $at): DailyReport {
            $report = DailyReport::query()->create([
                'client_id' => $clientId,
                'project_id' => $project->id,
                'user_id' => $user->id,
                'day' => $at->copy()->timezone('Africa/Cairo')->toDateString(),
                'note' => $note,
                'reported_at' => $at,
            ]);

            // Through the project, so a phase of another one is simply not found.
            foreach ($project->phases()->whereIn('ulid', array_keys($progress))->get() as $phase) {
                $this->updatePhase->handle($phase, $progress[$phase->ulid], $at);
            }

            ProjectLog::record($project, 'report.submitted', 'تقرير يومي', ['report' => $report->ulid], $user);

            return $report;
        });
    }
}
