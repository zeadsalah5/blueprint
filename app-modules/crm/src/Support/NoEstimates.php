<?php

declare(strict_types=1);

namespace Finishing\Crm\Support;

use Finishing\Crm\Contracts\LeadEstimates;
use Finishing\Crm\Data\LeadEstimateData;

/** For an installation without the pricing module. */
final class NoEstimates implements LeadEstimates
{
    public function forLead(int $leadId): ?LeadEstimateData
    {
        return null;
    }

    public function pdf(int $leadId): ?string
    {
        return null;
    }
}
