<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Support;

use Carbon\CarbonInterface;
use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\CoverageBasis;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Models\WarrantyItem;

/** Whether a problem reported on a given day is the company's to fix for free. */
final readonly class CoverageDecision
{
    private function __construct(public Coverage $coverage, public CoverageBasis $basis) {}

    public static function make(?Warranty $warranty, ?WarrantyItem $item, CarbonInterface $day): self
    {
        $basis = match (true) {
            $warranty === null => CoverageBasis::NoWarranty,
            $item === null => CoverageBasis::NotListed,
            $item->isCoveredOn($day) => CoverageBasis::InWarranty,
            default => CoverageBasis::Expired,
        };

        return new self($basis === CoverageBasis::InWarranty ? Coverage::Covered : Coverage::Paid, $basis);
    }
}
