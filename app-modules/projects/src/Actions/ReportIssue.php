<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Carbon\CarbonInterface;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\User;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\SiteIssue;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Records a problem on site. */
final class ReportIssue implements Action
{
    public function handle(Project $project, User $user, string $clientId, string $title, ?string $details, CarbonInterface $at): SiteIssue
    {
        return DB::transaction(static function () use ($project, $user, $clientId, $title, $details, $at): SiteIssue {
            $issue = SiteIssue::query()->create([
                'client_id' => $clientId, 'project_id' => $project->id, 'user_id' => $user->id,
                'title' => $title, 'details' => $details, 'reported_at' => $at,
            ]);

            ProjectLog::record($project, 'issue.reported', 'بلاغ مشكلة', ['issue' => $title], $user, isPublic: false);

            return $issue;
        });
    }
}
