<?php

declare(strict_types=1);

namespace Finishing\Crm\Policies;

use Finishing\Crm\Models\EngineerSlot;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;

/**
 * Who may manage the engineers' calendar.
 *
 * A site supervisor sees it: it is their own day, and they are the one who
 * knows they are stuck on a job in Obour. They may not delete a window, so a
 * booked appointment cannot vanish from under the customer who agreed to it —
 * cancelling it is the explicit route, and that puts the lead back.
 *
 * Sales agents can read the calendar, because booking a visit from a lead
 * needs to know what is free, but they do not edit an engineer's availability.
 */
class EngineerSlotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
            StaffRole::SalesAgent->value,
            StaffRole::SiteSupervisor->value,
        ]);
    }

    public function view(User $user, EngineerSlot $slot): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    /** Not once booked: moving it would change an agreed time silently. */
    public function update(User $user, EngineerSlot $slot): bool
    {
        return $this->manages($user) && ! $slot->isBooked();
    }

    public function delete(User $user, EngineerSlot $slot): bool
    {
        return $this->manages($user) && ! $slot->isBooked();
    }

    /** Cancelling a booked visit: sales owns the customer conversation. */
    public function release(User $user, ?EngineerSlot $slot = null): bool
    {
        return $user->hasRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
            StaffRole::SalesAgent->value,
        ]);
    }

    private function manages(User $user): bool
    {
        return $user->hasRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
            StaffRole::SiteSupervisor->value,
        ]);
    }
}
