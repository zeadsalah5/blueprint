<?php

declare(strict_types=1);

namespace Finishing\Analytics\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Identity\Policies\RolePolicy;

/** Visitors' addresses. The same people who decide what is measured. */
class VisitPolicy extends RolePolicy
{
    /** @return list<StaffRole> */
    protected function roles(): array
    {
        return [StaffRole::SeoManager];
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user): bool
    {
        return false;
    }
}
