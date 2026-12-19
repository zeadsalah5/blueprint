<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Spatie\LaravelData\Data;

/**
 * Everything a publish check is allowed to see about a landing page.
 *
 * A DTO rather than the model, so a check can live in any module — the
 * local-project rule belongs with `portfolio` in spirit and must not drag a
 * dependency on `catalog` along with it.
 */
class LandingContext extends Data
{
    public function __construct(
        public int $serviceId,
        public int $areaId,
        /** Null while the page is new and has no row yet. */
        public ?int $landingPageId,
        public string $intro,
        public int $wordCount,
        /**
         * The highest overlap with any other published landing page, 0-100.
         * Measured once by the assessing Action rather than by the check, so
         * the admin can store and show it without a second pass over every
         * page.
         */
        public int $similarityPercent = 0,
    ) {}
}
