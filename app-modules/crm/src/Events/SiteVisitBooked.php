<?php

declare(strict_types=1);

namespace Finishing\Crm\Events;

use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A lead took an engineer's slot. Dispatched after the transaction commits.
 */
final class SiteVisitBooked
{
    use Dispatchable;

    public function __construct(
        public readonly Lead $lead,
        public readonly EngineerSlot $slot,
        /** Whether the customer could actually be told. */
        public readonly bool $customerNotified,
    ) {}
}
