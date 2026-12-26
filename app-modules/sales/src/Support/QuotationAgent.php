<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Identity\Models\User;
use Finishing\Sales\Models\Quotation;

/** Whoever holds the lead now, or else whoever wrote the quotation. */
final class QuotationAgent
{
    public function __construct(private readonly LeadDeals $leads) {}

    public function of(Quotation $quotation): ?User
    {
        return User::query()->find($this->leads->find($quotation->lead_id)->assignedTo ?? $quotation->created_by);
    }
}
