<?php

declare(strict_types=1);

namespace Finishing\Core\Actions;

use Finishing\Core\Data\HeroImagesData;
use Finishing\Core\Data\ImageData;
use Finishing\Core\Models\SiteImage;

/** The homepage hero's images, each with its own description or none: there is no page name to fall back to. */
final class GetHeroImages implements Action
{
    public function handle(string $locale): HeroImagesData
    {
        $images = SiteImage::query()->with('media')->where('key', SiteImage::HOMEPAGE)->first();

        $of = static fn (string $collection): ImageData => $images === null
            ? new ImageData
            : ImageData::forMedia($images, $collection, locale: $locale);

        return new HeroImagesData(
            main: $of(SiteImage::HERO_MAIN),
            side: $of(SiteImage::HERO_SIDE),
            sideTwo: $of(SiteImage::HERO_SIDE_TWO),
        );
    }
}
