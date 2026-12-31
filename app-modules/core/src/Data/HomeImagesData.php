<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Spatie\LaravelData\Data;

/** The homepage's own images, and those of the service pages. A missing one draws its placeholder frame. */
class HomeImagesData extends Data
{
    public function __construct(
        public ImageData $main,
        public ImageData $side,
        public ImageData $sideTwo,
        public ImageData $aboutMain,
        public ImageData $aboutSide,
        public ImageData $services,
        public ImageData $servicesRows,
        public ImageData $servicesSplit,
        public ImageData $stages,
    ) {}
}
