<?php

declare(strict_types=1);

namespace Finishing\Pricing\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;

/**
 * Prices belong to the admin and the sales manager, reading included: the
 * list shows changes scheduled for dates nobody outside should know yet.
 *
 * One policy for price rules and estimate templates, since a quantity in a
 * template moves the total exactly as a price does.
 */
class PricingPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->allowed($user);
    }

    public function update(User $user): bool
    {
        return $this->allowed($user);
    }

    public function delete(User $user): bool
    {
        return $this->allowed($user);
    }

    private function allowed(User $user): bool
    {
        return $user->hasAnyRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
        ]);
    }
}
