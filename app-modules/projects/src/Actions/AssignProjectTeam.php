<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Changes who runs a project and who is on site. */
final class AssignProjectTeam implements Action
{
    public function handle(Project $project, int $managerId, int $supervisorId): void
    {
        DB::transaction(static function () use ($project, $managerId, $supervisorId): void {
            $project->update(['manager_id' => $managerId, 'supervisor_id' => $supervisorId]);
            ProjectLog::record($project, 'project.team_changed', 'تغيير فريق المشروع', ['manager' => $managerId, 'supervisor' => $supervisorId], isPublic: false);
        });
    }
}
