<?php

declare(strict_types=1);

namespace Finishing\Pricing\Contracts;

use Finishing\Catalog\Enums\PriceUnit;

/** The price list, for a module that wants a figure to compare its own with. */
interface GuidePrices
{
    /**
     * @return array{min: int, max: int}|null piasters per unit, or null when it is not priced
     */
    public function for(int $serviceId, ?int $levelId, PriceUnit $unit): ?array;
}
