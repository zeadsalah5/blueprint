<?php

declare(strict_types=1);

namespace Finishing\Sales\Data;

use Spatie\LaravelData\Data;

class SignatureInput extends Data
{
    public function __construct(
        public string $name,
        /** A PNG data URL from the page's canvas. */
        public string $drawing,
        public string $code,
        /** Of the contract as it was on screen. */
        public string $fingerprint,
        public ?string $ip = null,
        public ?string $userAgent = null,
    ) {}
}
