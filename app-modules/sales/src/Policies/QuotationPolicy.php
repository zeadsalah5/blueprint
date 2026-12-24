<?php

declare(strict_types=1);

namespace Finishing\Sales\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Sales\Models\Quotation;

/** The same people as the lead behind it. Nobody deletes one: it is what a customer was offered. */
class QuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return Quotation::isManager($user) || $user->hasRole(StaffRole::SalesAgent->value);
    }

    public function view(User $user, Quotation $quotation): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        $query = Quotation::query()->whereKey($quotation->getKey());
        Quotation::narrow($query, $user);

        return $query->exists();
    }

    /** Made from the lead, never from an empty form. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Quotation $quotation): bool
    {
        return $this->view($user, $quotation);
    }

    public function delete(User $user, Quotation $quotation): bool
    {
        return false;
    }

    /** The prices, the tax and the contract wording are the owner's. */
    public function configure(User $user): bool
    {
        return $user->hasAnyRole([StaffRole::SuperAdmin->value, StaffRole::Admin->value]);
    }
}
