<?php

declare(strict_types=1);

namespace Finishing\Crm\Events;

use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Illuminate\Foundation\Events\Dispatchable;

/** A booked visit was cancelled and its slot handed back. */
final class SiteVisitReleased
{
    use Dispatchable;

    public function __construct(
        public readonly Lead $lead,
        public readonly EngineerSlot $slot,
    ) {}
}
