<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Spatie\LaravelData\Data;

/** The homepage hero's three frames. A missing one draws the brand frame. */
class HeroImagesData extends Data
{
    public function __construct(
        public ImageData $main,
        public ImageData $side,
        public ImageData $sideTwo,
    ) {}
}
