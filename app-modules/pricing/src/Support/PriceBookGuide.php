<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Pricing\Contracts\GuidePrices;

final class PriceBookGuide implements GuidePrices
{
    public function __construct(private readonly PriceBook $book) {}

    public function for(int $serviceId, ?int $levelId, PriceUnit $unit): ?array
    {
        // One query however many lines a quotation has.
        $prices = once(fn () => $this->book->current());
        $rule = PriceBook::find($prices, $serviceId, $levelId ?? 0, $unit);

        return $rule === null || $rule->min_price === null || $rule->max_price === null
            ? null
            : ['min' => $rule->min_price->piasters, 'max' => $rule->max_price->piasters];
    }
}
