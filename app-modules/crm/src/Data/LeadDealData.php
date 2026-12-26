<?php

declare(strict_types=1);

namespace Finishing\Crm\Data;

use Spatie\LaravelData\Data;

class LeadDealData extends Data
{
    public function __construct(
        public int $id,
        public string $reference,
        public string $name,
        public string $phone,
        public ?string $email,
        public string $locale,
        public ?int $areaId,
        public ?int $assignedTo,
        /** The visit is booked, or an earlier quotation already went out. */
        public bool $canBeQuoted,
        /** As the customer wrote them, if they did. */
        public ?int $sizeSqm = null,
        public ?int $finishingLevelId = null,
    ) {}
}
