<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data;

use Finishing\Catalog\Enums\AreaLevel;
use Spatie\LaravelData\Data;

/**
 * One node of the areas tree.
 *
 * Coordinates are decimal strings, not floats: they are passed straight to a
 * `decimal(10,7)` column and a float round-trip would quietly move a pin.
 */
final class AreaData extends Data
{
    /**
     * @param  array<string, string>  $name  keyed by locale: ar, en
     * @param  array<string, string>|null  $intro
     * @param  array<string, string|null>|null  $introHeading
     * @param  list<array<string, string|null>>|null  $notes
     */
    public function __construct(
        public readonly array $name,
        public readonly string $slug,
        public readonly AreaLevel $level,
        public readonly ?int $parentId = null,
        public readonly ?array $intro = null,
        public readonly ?string $latitude = null,
        public readonly ?string $longitude = null,
        public readonly int $sort = 0,
        public readonly ?array $introHeading = null,
        public readonly ?array $notes = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'parent_id' => $this->parentId,
            'name' => $this->name,
            'intro' => $this->intro,
            'intro_heading' => $this->introHeading,
            'notes' => $this->notes,
            'slug' => $this->slug,
            'level' => $this->level,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'sort' => $this->sort,
        ];
    }
}
