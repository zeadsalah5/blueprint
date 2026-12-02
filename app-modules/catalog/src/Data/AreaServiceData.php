<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data;

use Spatie\LaravelData\Data;

/**
 * One service x area pairing.
 *
 * `landingPageId` stays nullable and unvalidated against a table: landing
 * pages belong to the seo module (phase 04) and this module may not import
 * them (CLAUDE.md).
 */
final class AreaServiceData extends Data
{
    public function __construct(
        public readonly int $areaId,
        public readonly int $serviceId,
        public readonly bool $isActive,
        public readonly ?int $landingPageId = null,
    ) {}
}
