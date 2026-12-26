<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Policies;

use Finishing\Aftercare\Models\Warranty;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\ProjectDirectory;

/** Whoever may open the project reads its warranty. Only the administrators commit the company to one. */
class WarrantyPolicy
{
    public function __construct(private readonly ProjectDirectory $projects) {}

    public function viewAny(User $user): bool
    {
        return $this->projects->mayBrowse($user);
    }

    public function view(User $user, Warranty $warranty): bool
    {
        return $this->projects->isSeenBy($warranty->project_id, $user);
    }

    /** Preparing, editing, issuing and cancelling. */
    public function issue(User $user): bool
    {
        return $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Warranty $warranty): bool
    {
        return false;
    }

    public function delete(User $user, Warranty $warranty): bool
    {
        return false;
    }
}
