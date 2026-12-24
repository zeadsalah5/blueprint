<?php

declare(strict_types=1);

namespace Finishing\Projects\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Models\Project;

/** Read only until phase 10 gives a project something to change. */
class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            StaffRole::SuperAdmin->value, StaffRole::Admin->value, StaffRole::SalesManager->value,
            StaffRole::ProjectManager->value, StaffRole::Finance->value,
        ]);
    }

    public function view(User $user, Project $project): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Project $project): bool
    {
        return false;
    }

    public function delete(User $user, Project $project): bool
    {
        return false;
    }
}
