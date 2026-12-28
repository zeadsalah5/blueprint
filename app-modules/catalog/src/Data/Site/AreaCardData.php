<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Finishing\Catalog\Models\Area;
use Finishing\Core\Data\ImageData;
use Spatie\LaravelData\Data;

/**
 * One active area as a card or a pill.
 *
 * `servicesCount` counts only services switched on for that area, so the
 * number on the card is the number of services its page will actually list.
 */
class AreaCardData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
        public string $levelLabel,
        public ?string $regionName,
        public int $servicesCount,
        public ImageData $image,
        public string $placeholder,
        public bool $hasLocalPage = false,
    ) {}

    public static function forArea(Area $area, string $locale, ?string $regionName = null, ?int $servicesCount = null): self
    {
        return new self(
            slug: $area->slug,
            name: (string) $area->getTranslation('name', $locale),
            levelLabel: $area->level->publicLabel($locale),
            regionName: $regionName,
            servicesCount: $servicesCount ?? 0,
            image: ImageData::forMedia($area, Area::MEDIA_COVER, (string) $area->getTranslation('name', $locale), $locale),
            placeholder: Placeholder::forSlug($area->slug),
        );
    }
}
