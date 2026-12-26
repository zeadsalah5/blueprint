<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Carbon\CarbonImmutable;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\ProjectDirectory;
use Finishing\Projects\Data\ProjectFacts;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Models\Project;
use Illuminate\Database\Query\Builder;

final class ProjectRecords implements ProjectDirectory
{
    public function find(int $projectId): ?ProjectFacts
    {
        $project = Project::query()->with(['customer', 'area'])->find($projectId);

        return $project === null ? null : self::facts($project);
    }

    public function handedOver(CarbonImmutable $to, ?CarbonImmutable $from = null): array
    {
        $projects = Project::query()->with(['customer', 'area'])->where('status', ProjectStatus::Completed)
            ->where('finished_on', '<=', $to->toDateString())
            ->when($from, static fn ($query) => $query->where('finished_on', '>=', $from?->toDateString()))
            ->orderBy('id')->get();

        return array_values($projects->map(self::facts(...))->all());
    }

    public function mayBrowse(User $user): bool
    {
        return $user->can('viewAny', Project::class);
    }

    public function isSeenBy(int $projectId, User $user): bool
    {
        return $this->may('view', $projectId, $user);
    }

    public function isRunBy(int $projectId, User $user): bool
    {
        return $this->may('update', $projectId, $user);
    }

    public function idsSeenBy(User $user): Builder
    {
        return Project::query()->visibleTo($user)->select('id')->toBase();
    }

    private function may(string $ability, int $projectId, User $user): bool
    {
        $project = Project::query()->find($projectId);

        return $project !== null && $user->can($ability, $project);
    }

    private static function facts(Project $project): ProjectFacts
    {
        return new ProjectFacts(
            id: $project->id,
            ulid: $project->ulid,
            reference: $project->reference,
            contractReference: $project->contract_reference,
            customerId: $project->customer_id,
            customerName: $project->customer->name,
            customerEmail: blank($project->customer->email) ? null : $project->customer->email,
            place: $project->area?->name,
            propertyType: $project->property_type,
            managerId: $project->manager_id,
            supervisorId: $project->supervisor_id,
            handedOverOn: $project->status === ProjectStatus::Completed && $project->finished_on !== null
                ? CarbonImmutable::parse($project->finished_on->toDateString(), 'Africa/Cairo') : null,
        );
    }
}
