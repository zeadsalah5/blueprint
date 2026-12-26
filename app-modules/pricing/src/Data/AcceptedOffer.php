<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

/** Nothing here says whose it is. */
final readonly class AcceptedOffer
{
    public function __construct(
        public int $levelId,
        public ?int $areaId,
        /** Piasters, before tax. */
        public int $perSqm,
    ) {}
}
