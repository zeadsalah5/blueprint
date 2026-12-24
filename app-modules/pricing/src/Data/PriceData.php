<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Finishing\Catalog\Enums\PriceUnit;
use Spatie\LaravelData\Data;

/** A price as the panel hands it over. Amounts are piasters; both null withdraws it. */
class PriceData extends Data
{
    public function __construct(
        public int $serviceId,
        public ?int $finishingLevelId,
        public PriceUnit $unit,
        public ?int $minPrice,
        public ?int $maxPrice,
        /** `Y-m-d`, in Cairo. */
        public string $effectiveFrom,
        public ?string $note = null,
    ) {}
}
