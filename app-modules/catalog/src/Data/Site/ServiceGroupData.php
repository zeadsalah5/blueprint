<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Support\Icons;
use Spatie\LaravelData\Data;

/**
 * One service category with the published services under it.
 *
 * A category with no published service is never built: the services index
 * would otherwise print a heading over nothing, which is the "no heading
 * without content" rule in docs/design/README.md.
 */
class ServiceGroupData extends Data
{
    /**
     * @param  list<ServiceCardData>  $services
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $summary,
        public ?string $icon,
        public array $services,
    ) {}

    public function count(): int
    {
        return count($this->services);
    }

    /**
     * @param  list<ServiceCardData>  $services
     */
    public static function forCategory(ServiceCategory $category, array $services, string $locale): self
    {
        $summary = trim((string) $category->getTranslation('summary', $locale));
        $icon = $category->icon;

        return new self(
            slug: $category->slug,
            name: (string) $category->getTranslation('name', $locale),
            summary: $summary === '' ? null : $summary,
            icon: is_string($icon) && Icons::path($icon) !== null ? $icon : null,
            services: $services,
        );
    }
}
