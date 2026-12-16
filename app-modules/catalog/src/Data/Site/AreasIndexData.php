<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Spatie\LaravelData\Data;

/**
 * The areas index: the active regions, and the service-group availability
 * matrix the design draws as a table.
 *
 * A matrix cell is true only when some active area in that region has that
 * service group switched on. False renders as "حسب الطلب" — on request —
 * rather than as a cross, because the company will quote outside its listed
 * coverage; it just does not advertise a page there.
 */
class AreasIndexData extends Data
{
    /**
     * @param  list<RegionData>  $regions
     * @param  list<array{group: string, cells: list<bool>}>  $matrix
     * @param  list<array{slug: string, name: string, region: string}>  $index  every active area, for the search box
     */
    public function __construct(
        public array $regions,
        public array $matrix,
        public array $index,
    ) {}
}
