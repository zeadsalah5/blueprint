<?php

declare(strict_types=1);

namespace Finishing\Sales\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\Quotation;

/** Read only for everyone. An agent sees the contracts of their own leads. */
class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        return self::seesAll($user) || $user->hasRole(StaffRole::SalesAgent->value);
    }

    public function view(User $user, Contract $contract): bool
    {
        if (self::seesAll($user)) {
            return true;
        }

        return $user->hasRole(StaffRole::SalesAgent->value) && $user->can('view', $contract->quotation);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Contract $contract): bool
    {
        return false;
    }

    public function delete(User $user, Contract $contract): bool
    {
        return false;
    }

    public static function seesAll(User $user): bool
    {
        return Quotation::isManager($user) || $user->hasAnyRole([StaffRole::Finance->value, StaffRole::ProjectManager->value]);
    }
}
