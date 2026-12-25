<?php

declare(strict_types=1);

namespace Finishing\Identity\Support;

use Finishing\Identity\Models\Customer;

/**
 * Ties a customer's session to the address their code went to. When staff
 * correct the address, whoever was signed in through the old one is out.
 */
final class CustomerSession
{
    private const string KEY = 'customer_address';

    public static function start(Customer $customer): void
    {
        session()->put(self::KEY, self::mark($customer));
    }

    public static function end(): void
    {
        session()->forget(self::KEY);
    }

    public static function isCurrent(Customer $customer): bool
    {
        $mark = session()->get(self::KEY);

        return $mark === null || $mark === self::mark($customer);
    }

    private static function mark(Customer $customer): string
    {
        return hash('sha256', $customer->id.'|'.$customer->email);
    }
}
