<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Events\ProjectHandedOver;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** Pauses, resumes, hands over or reopens a project. */
final class ChangeProjectStatus implements Action
{
    public function handle(Project $project, ProjectStatus $status): void
    {
        DB::transaction(static function () use ($project, $status): void {
            $locked = Project::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canBecome($status)) {
                throw new ProjectRefused(ProjectProblem::NotAllowed);
            }

            $from = $locked->status;
            $locked->update([
                'status' => $status,
                'finished_on' => $status === ProjectStatus::Completed ? now('Africa/Cairo')->toDateString() : null,
            ]);

            ProjectLog::record($locked, 'project.status_changed', 'تغيير حالة المشروع', ['from' => $from->value, 'to' => $status->value]);

            if ($status === ProjectStatus::Completed) {
                Event::dispatch(new ProjectHandedOver($locked->id, $locked->ulid));
            }
        });

        $project->refresh();
    }
}
