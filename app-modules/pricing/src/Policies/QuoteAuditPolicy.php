<?php

declare(strict_types=1);

namespace Finishing\Pricing\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Pricing\Models\QuoteAudit;

/**
 * Sales read audits, agents included: they are the ones answering WhatsApp.
 * Nobody creates, edits or deletes one, because it records what a visitor saw.
 */
class QuoteAuditPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
            StaffRole::SalesAgent->value,
        ]);
    }

    public function view(User $user, QuoteAudit $audit): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, QuoteAudit $audit): bool
    {
        return false;
    }

    public function delete(User $user, QuoteAudit $audit): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
