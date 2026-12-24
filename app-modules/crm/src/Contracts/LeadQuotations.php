<?php

declare(strict_types=1);

namespace Finishing\Crm\Contracts;

/** The quotation button on a lead. Quotations belong to `sales`, which depends on this module. */
interface LeadQuotations
{
    public function isAvailable(): bool;

    /** Where the lead's latest quotation is, if it has one. */
    public function url(int $leadId): ?string;

    /** Opens a new one and says where it is, or returns null with nothing made. */
    public function start(int $leadId, ?int $userId): ?string;
}
