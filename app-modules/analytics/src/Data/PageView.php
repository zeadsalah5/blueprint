<?php

declare(strict_types=1);

namespace Finishing\Analytics\Data;

use Spatie\LaravelData\Data;

/** One page view, as the request described it. */
class PageView extends Data
{
    /** @param array<array-key, mixed> $query */
    public function __construct(
        public string $path,
        public string $host,
        public ?string $ip = null,
        public ?string $userAgent = null,
        public ?string $referrer = null,
        public array $query = [],
    ) {}
}
