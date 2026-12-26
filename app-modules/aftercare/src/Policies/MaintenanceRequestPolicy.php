<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Policies;

use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\ProjectDirectory;

/** The same people who see and run the project. */
class MaintenanceRequestPolicy
{
    public function __construct(private readonly ProjectDirectory $projects) {}

    public function viewAny(User $user): bool
    {
        return $this->projects->mayBrowse($user);
    }

    public function view(User $user, MaintenanceRequest $request): bool
    {
        return $this->projects->isSeenBy($request->project_id, $user);
    }

    /** Pricing, scheduling, closing and cancelling. */
    public function manage(User $user, MaintenanceRequest $request): bool
    {
        return $this->projects->isRunBy($request->project_id, $user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MaintenanceRequest $request): bool
    {
        return false;
    }

    public function delete(User $user, MaintenanceRequest $request): bool
    {
        return false;
    }
}
