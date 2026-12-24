<?php

declare(strict_types=1);

namespace Finishing\Projects\Field;

use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\FieldProjects;
use Finishing\Projects\Data\FieldProjectData;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Models\DailyReport;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\ProjectPhase;
use Finishing\Projects\Models\SiteCheckIn;

/** The projects under way that a member of staff supervises or manages. */
final class AssignedProjects implements FieldProjects
{
    public function forUser(int $userId): array
    {
        $user = User::query()->findOrFail($userId);
        $projects = Project::query()->onSiteFor($user)->where('status', ProjectStatus::Active)
            ->with(['phases', 'customer', 'area'])->orderBy('id')->get();
        $ids = $projects->modelKeys();

        $checkIns = SiteCheckIn::query()->whereIn('project_id', $ids)->where('user_id', $userId)
            ->selectRaw('project_id, max(checked_in_at) as latest')->groupBy('project_id')->pluck('latest', 'project_id');
        $reports = DailyReport::query()->whereIn('project_id', $ids)->where('user_id', $userId)
            ->selectRaw('project_id, max(reported_at) as latest')->groupBy('project_id')->pluck('latest', 'project_id');

        return array_values($projects->map(static fn (Project $project): FieldProjectData => new FieldProjectData(
            id: $project->ulid,
            name: $project->customer->name,
            place: $project->area->name ?? $project->reference,
            phases: array_values($project->phases->map(static fn (ProjectPhase $phase): array => [
                'id' => $phase->ulid, 'name' => $phase->name, 'progress' => $phase->progress,
            ])->all()),
            checkedInAt: self::iso($checkIns[$project->id] ?? null),
            reportedAt: self::iso($reports[$project->id] ?? null),
        ))->all());
    }

    private static function iso(mixed $utc): ?string
    {
        return is_string($utc) ? str_replace(' ', 'T', $utc).'Z' : null;
    }
}
