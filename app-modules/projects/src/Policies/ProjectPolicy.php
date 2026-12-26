<?php

declare(strict_types=1);

namespace Finishing\Projects\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Models\Project;

/** The office sees every project. A project manager sees and runs their own. */
class ProjectPolicy
{
    public static function seesAll(User $user): bool
    {
        return $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::SalesManager, StaffRole::Finance);
    }

    public function viewAny(User $user): bool
    {
        return self::seesAll($user) || $user->hasAnyStaffRole(StaffRole::ProjectManager);
    }

    public function view(User $user, Project $project): bool
    {
        return self::seesAll($user) || $this->runs($user, $project);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Project $project): bool
    {
        return $this->assign($user) || $this->runs($user, $project);
    }

    /** Who works on what is the administrators' decision. */
    public function assign(User $user): bool
    {
        return $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin);
    }

    /** Money is asked for, recorded and taken back by finance and the administrators, never by whoever runs the site. */
    public function collect(User $user, ?Project $project = null): bool
    {
        return $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::Finance);
    }

    public function delete(User $user, Project $project): bool
    {
        return false;
    }

    private function runs(User $user, Project $project): bool
    {
        return $user->hasAnyStaffRole(StaffRole::ProjectManager) && $project->manager_id === $user->id;
    }
}
