<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Finishing\Catalog\Enums\ServiceCardVariant;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Data\ImageData;
use Finishing\Core\Support\Icons;
use Spatie\LaravelData\Data;

/**
 * A published service as the public site needs it: already translated, already
 * resolved to an image or a placeholder, with no model behind it.
 *
 * `startingPrice` is a formatted string or null. Null is the normal case —
 * phase 02 made the column nullable precisely so a service with no agreed
 * price shows no price rather than a guess.
 */
class ServiceCardData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $summary,
        public ?string $icon,
        public ?string $categoryName,
        public ?string $categorySlug,
        public bool $isFeatured,
        public ServiceCardVariant $variant,
        public ImageData $image,
        public string $placeholder,
        public ?string $startingPrice = null,
        /** True when this service has a published landing page in the area being viewed. */
        public bool $hasLocalPage = false,
        /** True when the service exists in the area but is not switched on there. */
        public bool $onRequest = false,
    ) {}

    /**
     * The service's category must be loaded; the Actions all eager-load it.
     */
    public static function forService(Service $service, string $locale): self
    {
        $category = $service->category;
        $icon = $category?->icon;

        return new self(
            slug: $service->slug,
            name: (string) $service->getTranslation('name', $locale),
            summary: self::text($service, 'summary', $locale),
            icon: is_string($icon) && Icons::path($icon) !== null ? $icon : null,
            categoryName: $category === null ? null : (string) $category->getTranslation('name', $locale),
            categorySlug: $category?->slug,
            isFeatured: $service->is_featured,
            variant: $service->card_variant,
            image: ImageData::forMedia($service, Service::MEDIA_CARD, (string) $service->getTranslation('name', $locale), $locale),
            placeholder: Placeholder::forSlug($service->slug),
            startingPrice: $service->starting_price?->format(),
        );
    }

    /** The same card, flagged with how it is offered in one area. */
    public function inArea(bool $isActive, bool $hasLocalPage): self
    {
        $clone = clone $this;
        $clone->hasLocalPage = $hasLocalPage;
        $clone->onRequest = ! $isActive;

        return $clone;
    }

    private static function text(Service $service, string $field, string $locale): ?string
    {
        $value = trim((string) $service->getTranslation($field, $locale));

        return $value === '' ? null : $value;
    }
}
