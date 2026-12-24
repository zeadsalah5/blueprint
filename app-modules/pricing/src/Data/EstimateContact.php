<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Spatie\LaravelData\Data;

/** Who asked for the breakdown. Consent is checked before this is built. */
class EstimateContact extends Data
{
    public function __construct(
        public string $name,
        public string $phone,
        public ?string $email = null,
        public ?int $areaId = null,
    ) {}
}
