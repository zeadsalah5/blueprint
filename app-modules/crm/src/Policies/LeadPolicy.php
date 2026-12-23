<?php

declare(strict_types=1);

namespace Finishing\Crm\Policies;

use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;

/**
 * Who may see and touch a lead.
 *
 * The rule the brief names as an acceptance criterion: a `sales_agent` sees
 * only the leads assigned to them. An agent's pipeline is their own
 * performance and their own customers' contact details, and a panel that
 * shows everybody everything turns a sales team into a free-for-all.
 *
 * The policy guards one record. `LeadResource::getEloquentQuery()` narrows the
 * list as well, because a policy alone would leave an agent browsing a table
 * of rows that 403 when clicked — and it would still leak the names and
 * numbers in the columns.
 *
 * Deleting is kept to managers. A lead is the record of somebody asking for
 * help, and an agent who loses one should mark it lost with a reason, not
 * make it disappear.
 */
class LeadPolicy
{
    /** Anyone on the sales side may open the list; what is in it differs. */
    public function viewAny(User $user): bool
    {
        return $this->isSales($user);
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->isManager($user)
            || ($this->isAgent($user) && $lead->assigned_to === $user->id);
    }

    /** Staff enter leads that arrive by phone or in person. */
    public function create(User $user): bool
    {
        return $this->isSales($user);
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->view($user, $lead);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $this->isManager($user);
    }

    public function restore(User $user, Lead $lead): bool
    {
        return $this->isManager($user);
    }

    public function forceDelete(User $user, Lead $lead): bool
    {
        return $user->hasRole(StaffRole::SuperAdmin->value);
    }

    /**
     * Only a manager moves a lead from one agent to another.
     *
     * The lead is optional because the panel asks this question two ways: of
     * one record, before running the action, and of the class, to decide
     * whether to draw the "assigned to" column and filter at all. Laravel
     * calls a policy method with no model for the second, so requiring one
     * would make `can('reassign', Lead::class)` a fatal error rather than a
     * false — which is exactly what it did the first time round.
     */
    public function reassign(User $user, ?Lead $lead = null): bool
    {
        return $this->isManager($user);
    }

    private function isSales(User $user): bool
    {
        return $this->isManager($user) || $this->isAgent($user);
    }

    private function isManager(User $user): bool
    {
        return $user->hasAnyRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
        ]);
    }

    private function isAgent(User $user): bool
    {
        return $user->hasRole(StaffRole::SalesAgent->value);
    }
}
