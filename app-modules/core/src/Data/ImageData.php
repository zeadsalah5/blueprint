<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Finishing\Core\Contracts\HasPublicImages;
use Spatie\LaravelData\Data;

/**
 * One public image, ready for a `<picture>`: the AVIF and WebP srcsets from
 * `HasImageConversions`, the original as the fallback, and the alternative
 * text.
 *
 * `empty()` is the gate every template goes through. No image means the
 * design's own placeholder frame renders instead — never a stock photo, and
 * never an image presented as the company's own work (brand rule).
 */
class ImageData extends Data
{
    public function __construct(
        public ?string $url = null,
        public ?string $webp = null,
        public ?string $avif = null,
        public ?string $alt = null,
        /** Width over height of the original, when it is known. */
        public ?float $ratio = null,
    ) {}

    public static function forMedia(HasPublicImages $model, string $collection, ?string $alt = null, ?string $locale = null): self
    {
        $media = $model->getFirstMedia($collection);

        if ($media === null) {
            return new self;
        }

        $webp = $model->srcset($collection, 'webp');
        $avif = $model->srcset($collection, 'avif');

        // The media's own alt text wins; a caller's fallback is used only when
        // the editor left it blank. An image with neither stays decorative
        // rather than getting a made-up description. One language's text never
        // stands in for the other's.
        $own = $media->getCustomProperty('alt.'.($locale ?? app()->getLocale()));

        $width = $media->getCustomProperty('width');
        $height = $media->getCustomProperty('height');

        return new self(
            url: $media->getUrl(),
            webp: $webp === '' ? null : $webp,
            avif: $avif === '' ? null : $avif,
            alt: is_string($own) && trim($own) !== '' ? trim($own) : $alt,
            ratio: is_int($width) && is_int($height) && $height > 0 ? $width / $height : null,
        );
    }

    /** Named `missing()` because `Data::empty()` is already a static factory. */
    public function missing(): bool
    {
        return $this->url === null;
    }
}
