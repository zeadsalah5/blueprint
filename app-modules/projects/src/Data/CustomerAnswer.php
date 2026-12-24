<?php

declare(strict_types=1);

namespace Finishing\Projects\Data;

use Finishing\Identity\Models\Customer;

/** Who answered and from where, kept beside the answer. */
final readonly class CustomerAnswer
{
    public function __construct(
        public Customer $customer,
        public ?string $ip,
        public ?string $userAgent,
    ) {}
}
