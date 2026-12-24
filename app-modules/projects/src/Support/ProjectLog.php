<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Finishing\Projects\Events\ProjectChanged;
use Finishing\Projects\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;

/** One line in the activity log and one event for every change, always together. */
final class ProjectLog
{
    /**
     * @param  array<string, mixed>  $details
     */
    public static function record(Project $project, string $change, string $words, array $details = [], ?Model $by = null, bool $isPublic = true): void
    {
        $log = activity()->performedOn($project)->event($change)->withProperties($details);

        if ($by !== null) {
            $log->causedBy($by);
        }

        $log->log($words);

        Event::dispatch(new ProjectChanged($project->id, $project->ulid, $change, $details, $isPublic));
    }
}
