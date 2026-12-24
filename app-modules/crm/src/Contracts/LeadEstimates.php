<?php

declare(strict_types=1);

namespace Finishing\Crm\Contracts;

use Finishing\Crm\Data\LeadEstimateData;

/**
 * The estimate a lead came with, if it came from the calculator.
 *
 * A contract because estimates belong to `pricing`, which already depends on
 * this module to create the lead. Asking for them directly would close the
 * loop.
 */
interface LeadEstimates
{
    public function forLead(int $leadId): ?LeadEstimateData;

    /** The estimate's PDF bytes, or null when there is none. */
    public function pdf(int $leadId): ?string;
}
