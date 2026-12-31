<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

use Spatie\MediaLibrary\HasMedia;

/**
 * A model whose images are shown on the public site.
 *
 * `HasMedia` alone is not enough to type against: the public site needs the
 * srcset that `HasImageConversions` builds, and a bare `HasMedia` says nothing
 * about conversions. Implementing this is the promise that the model carries
 * the one platform conversion set (ADR 32), which is what lets `ImageData`
 * take any of them without a `method_exists` check.
 */
interface HasPublicImages extends HasMedia
{
    /**
     * "…/webp-400.webp 400w, …/webp-800.webp 800w" for one collection.
     */
    public function srcset(string $collection = 'default', string $format = 'webp'): string;

    /** The absolute URL of the image a shared link to this record shows. */
    public function shareImageUrl(): ?string;
}
