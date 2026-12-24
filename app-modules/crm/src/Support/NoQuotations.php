<?php

declare(strict_types=1);

namespace Finishing\Crm\Support;

use Finishing\Crm\Contracts\LeadQuotations;

/** For an installation without the sales module. */
final class NoQuotations implements LeadQuotations
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function url(int $leadId): ?string
    {
        return null;
    }

    public function start(int $leadId, ?int $userId): ?string
    {
        return null;
    }
}
