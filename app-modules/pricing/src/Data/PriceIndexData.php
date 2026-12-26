<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Carbon\CarbonImmutable;
use Finishing\Core\ValueObjects\Money;

final readonly class PriceIndexData
{
    /**
     * @param  array<int, string>  $levels  Name by id, only those with a figure this month.
     * @param  array<int, int>  $slots  Each level's own colour on the chart, whichever others are there.
     * @param  list<array{name: string|null, cells: array<int, array{price: Money, offers: int, from: string|null}|null>}>  $rows
     *                                                                                                                             The first is everywhere together, with no name. `from` names the wider area a figure was borrowed from.
     * @param  list<array{level: int, points: list<array{month: CarbonImmutable, price: Money}>}>  $trend  A year at most.
     */
    public function __construct(
        public CarbonImmutable $month,
        public array $levels,
        public array $slots,
        public array $rows,
        public array $trend,
    ) {}
}
