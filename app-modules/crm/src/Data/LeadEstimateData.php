<?php

declare(strict_types=1);

namespace Finishing\Crm\Data;

use Spatie\LaravelData\Data;

/** A saved estimate as the lead screen shows it: already worded, nothing left to calculate. */
class LeadEstimateData extends Data
{
    public function __construct(
        public string $total,
        public string $unit,
        /** @var array<int, string> */
        public array $lines,
        public string $fileName,
    ) {}
}
