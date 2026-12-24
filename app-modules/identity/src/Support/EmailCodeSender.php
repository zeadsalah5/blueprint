<?php

declare(strict_types=1);

namespace Finishing\Identity\Support;

use Finishing\Identity\Contracts\CustomerCodeSender;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Notifications\CustomerLoginCodeMail;

final class EmailCodeSender implements CustomerCodeSender
{
    public function send(Customer $customer, string $code): void
    {
        $customer->notify(new CustomerLoginCodeMail($code));
    }

    public function canReach(Customer $customer): bool
    {
        return filled($customer->email);
    }

    public function isAvailable(): bool
    {
        // The log driver is how a code is read while developing. In production
        // it means nobody gets one.
        return ! app()->isProduction() || ! in_array(config('mail.default'), ['log', 'array'], true);
    }
}
