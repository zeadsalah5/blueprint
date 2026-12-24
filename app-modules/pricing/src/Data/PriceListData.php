<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Finishing\Core\ValueObjects\Money;
use Illuminate\Support\Carbon;

/**
 * The /prices page, ready to print. A plain readonly class: it goes from one
 * Action to one view and is never serialised.
 */
final class PriceListData
{
    /**
     * @param  list<string>  $levels  column headings
     * @param  list<array{name: string, rows: list<array{name: string, unit: string, cells: list<array{min: Money, max: Money}|null>}>}>  $sections
     * @param  array{service: string, unit: string, min: Money, max: Money}|null  $headline
     */
    public function __construct(
        public readonly array $levels,
        public readonly array $sections,
        public readonly ?Carbon $updatedOn,
        public readonly ?array $headline,
    ) {}
}
