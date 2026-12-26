<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Data;

use Carbon\CarbonImmutable;

final readonly class VisitPlan
{
    public function __construct(
        public int $supervisorId,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        /** The address, and anything else the supervisor needs. Not shown to the customer. */
        public ?string $instructions = null,
    ) {}
}
