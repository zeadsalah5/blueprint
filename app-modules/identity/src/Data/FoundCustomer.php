<?php

declare(strict_types=1);

namespace Finishing\Identity\Data;

use Finishing\Identity\Models\Customer;

final readonly class FoundCustomer
{
    public function __construct(
        public Customer $customer,
        /** The email belongs to somebody else, so it was not stored on this customer. */
        public bool $emailTaken,
    ) {}
}
