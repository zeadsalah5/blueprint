<?php

declare(strict_types=1);

namespace Finishing\Projects\Contracts;

use Carbon\CarbonImmutable;
use Finishing\Identity\Models\User;
use Finishing\Projects\Data\ProjectFacts;
use Illuminate\Database\Query\Builder;

/** Projects as other modules see them, and which staff may see and run each. */
interface ProjectDirectory
{
    public function find(int $projectId): ?ProjectFacts;

    /**
     * Projects handed over and not reopened since, by the day of the handover.
     *
     * @return list<ProjectFacts>
     */
    public function handedOver(CarbonImmutable $to, ?CarbonImmutable $from = null): array;

    public function mayBrowse(User $user): bool;

    public function isSeenBy(int $projectId, User $user): bool;

    public function isRunBy(int $projectId, User $user): bool;

    /** The ids of the projects this member of staff may open, for use inside another query. */
    public function idsSeenBy(User $user): Builder;
}
