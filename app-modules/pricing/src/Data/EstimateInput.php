<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Finishing\Catalog\Enums\PropertyType;
use Spatie\LaravelData\Data;

/** What the visitor told the calculator. */
class EstimateInput extends Data
{
    public function __construct(
        public PropertyType $propertyType,
        public int $sqm,
        public int $rooms,
        public int $bathrooms,
        public int $finishingLevelId,
        /** @var array<int, string> ulids of the optional template items chosen */
        public array $extras = [],
    ) {}
}
