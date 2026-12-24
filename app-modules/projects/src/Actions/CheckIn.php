<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Carbon\CarbonInterface;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\User;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\SiteCheckIn;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Records that a supervisor reached the site. Once a day, and the first time counts. */
final class CheckIn implements Action
{
    public function handle(Project $project, User $user, CarbonInterface $at): SiteCheckIn
    {
        return DB::transaction(static function () use ($project, $user, $at): SiteCheckIn {
            $checkIn = SiteCheckIn::query()->createOrFirst(
                ['project_id' => $project->id, 'user_id' => $user->id, 'day' => $at->copy()->timezone('Africa/Cairo')->toDateString()],
                ['checked_in_at' => $at],
            );

            if ($checkIn->wasRecentlyCreated) {
                ProjectLog::record($project, 'site.checked_in', 'تسجيل حضور في الموقع', by: $user, isPublic: false);
            }

            return $checkIn;
        });
    }
}
