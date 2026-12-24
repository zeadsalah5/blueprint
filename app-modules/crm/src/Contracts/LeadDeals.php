<?php

declare(strict_types=1);

namespace Finishing\Crm\Contracts;

use Finishing\Crm\Data\LeadDealData;
use Illuminate\Database\Query\Builder;

/** What `sales` may know about a lead, and the two moves it makes to one. */
interface LeadDeals
{
    public function find(int $leadId): ?LeadDealData;

    /** The ids of one agent's leads, as a subquery. */
    public function assignedTo(int $userId): Builder;

    public function markQuoted(int $leadId): void;

    public function markWon(int $leadId): void;
}
