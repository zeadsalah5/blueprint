<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Spatie\LaravelData\Data;

/**
 * A governorate and the active areas beneath it, at any depth.
 *
 * The tree is three levels deep, but a visitor looking for "الشيخ زايد" does
 * not care whether it is a city or a district — so the region flattens its
 * whole active subtree into one list and keeps the level only as a label.
 */
class RegionData extends Data
{
    /**
     * @param  list<AreaCardData>  $areas
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $intro,
        public array $areas,
    ) {}

    public function count(): int
    {
        return count($this->areas);
    }

    public function first(): ?AreaCardData
    {
        return $this->areas[0] ?? null;
    }

    /**
     * Everything after the featured first card.
     *
     * @return list<AreaCardData>
     */
    public function rest(): array
    {
        return array_slice($this->areas, 1);
    }
}
