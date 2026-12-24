<?php

declare(strict_types=1);

namespace Finishing\Sales\Data;

use Carbon\CarbonInterface;

final readonly class ExtraWork
{
    public function __construct(
        public string $reference,
        public string $title,
        public string $description,
        public int $amount,
        public int $customerId,
        public CarbonInterface $approvedAt,
        public ?string $ip,
    ) {}
}
