<?php

declare(strict_types=1);

namespace Finishing\Identity\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;

/**
 * A policy that asks only "is this your job?".
 *
 * Filament allows everything on a model with no policy, so a resource without
 * one is open to every role that can sign in. Each module extends this with
 * its own list of roles; records that also belong to somebody, as a lead does,
 * need a policy of their own.
 */
abstract class RolePolicy
{
    /**
     * Who may do this work, besides the two administrators.
     *
     * @return list<StaffRole>
     */
    abstract protected function roles(): array;

    public function viewAny(User $user): bool
    {
        return $this->allows($user);
    }

    public function view(User $user): bool
    {
        return $this->allows($user);
    }

    public function create(User $user): bool
    {
        return $this->allows($user);
    }

    public function update(User $user): bool
    {
        return $this->allows($user);
    }

    public function reorder(User $user): bool
    {
        return $this->allows($user);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user);
    }

    public function restore(User $user): bool
    {
        return $this->allows($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->allows($user);
    }

    /** The one action nobody can undo. */
    public function forceDelete(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    private function allows(User $user): bool
    {
        return $user->hasAnyStaffRole(StaffRole::SuperAdmin, StaffRole::Admin, ...$this->roles());
    }
}
