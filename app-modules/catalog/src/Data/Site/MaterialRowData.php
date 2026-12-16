<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Spatie\LaravelData\Data;

/**
 * One row of the material comparison table: a material category, then the
 * products offered in it at each quality tier.
 *
 * The columns are the four `QualityTier` cases in rank order, so a cell is
 * null when the company has nothing published in that category at that tier —
 * rendered as an empty cell, never as an invented product name.
 */
class MaterialRowData extends Data
{
    /**
     * @param  list<string|null>  $cells  one per quality tier, in rank order
     */
    public function __construct(
        public string $category,
        public array $cells,
    ) {}
}
