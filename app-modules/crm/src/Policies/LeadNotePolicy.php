<?php

declare(strict_types=1);

namespace Finishing\Crm\Policies;

use Finishing\Crm\Models\LeadNote;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;

/**
 * A note is as private as the lead it is about.
 *
 * It carries the same customer in a less structured form — "رقمه الصحيح هو
 * …", "زوجته هي من تقرر" — so it follows the lead's own rule: a sales agent
 * reaches the notes on their own leads and nobody else's.
 *
 * It also has to exist at all, because Filament authorises `viewAny` on the
 * related model before it will render a relation manager. Without this the
 * notes panel simply never appeared, which is how it was found.
 *
 * Notes cannot be edited, only written and deleted. A note that can be
 * rewritten is a note nobody can rely on having read, and the timeline is
 * meant to be the record of what was actually known when.
 */
class LeadNotePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isSales($user);
    }

    public function view(User $user, LeadNote $note): bool
    {
        return $this->canReachLead($user, $note);
    }

    public function create(User $user): bool
    {
        return $this->isSales($user);
    }

    /** Deliberately false: see the note on the class. */
    public function update(User $user, LeadNote $note): bool
    {
        return false;
    }

    public function delete(User $user, LeadNote $note): bool
    {
        return $this->canReachLead($user, $note);
    }

    private function canReachLead(User $user, LeadNote $note): bool
    {
        $lead = $note->lead;

        return $lead !== null && $user->can('view', $lead);
    }

    private function isSales(User $user): bool
    {
        return $user->hasAnyRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
            StaffRole::SalesAgent->value,
        ]);
    }
}
