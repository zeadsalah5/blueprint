<?php

declare(strict_types=1);

namespace Finishing\Core\Actions;

use Finishing\Core\Data\HomeImagesData;
use Finishing\Core\Data\ImageData;
use Finishing\Core\Models\SiteImage;

/** The homepage's images, each with its own description or none: there is no page name to fall back to. */
final class GetHomeImages implements Action
{
    public function handle(string $locale): HomeImagesData
    {
        $images = SiteImage::query()->with('media')->where('key', SiteImage::HOMEPAGE)->first();

        $of = static fn (string $collection): ImageData => $images === null
            ? new ImageData
            : ImageData::forMedia($images, $collection, locale: $locale);

        return new HomeImagesData(
            main: $of(SiteImage::HERO_MAIN),
            side: $of(SiteImage::HERO_SIDE),
            sideTwo: $of(SiteImage::HERO_SIDE_TWO),
            aboutMain: $of(SiteImage::ABOUT_MAIN),
            aboutSide: $of(SiteImage::ABOUT_SIDE),
            services: $of(SiteImage::SERVICES_MAIN),
            servicesRows: $of(SiteImage::SERVICES_ROWS),
            servicesSplit: $of(SiteImage::SERVICES_SPLIT),
            stages: $of(SiteImage::STAGES),
        );
    }
}
