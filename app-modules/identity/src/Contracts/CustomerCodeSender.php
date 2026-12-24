<?php

declare(strict_types=1);

namespace Finishing\Identity\Contracts;

use Finishing\Identity\Models\Customer;

/**
 * How a sign-in code reaches a customer.
 *
 * Email today, because no SMS or WhatsApp provider is connected. Either one is
 * another driver of this, and the sign-in page does not change.
 */
interface CustomerCodeSender
{
    public function send(Customer $customer, string $code): void;

    /** Whether we hold an address for this customer that it can use. */
    public function canReach(Customer $customer): bool;

    /** Whether it delivers anything at all on this installation. */
    public function isAvailable(): bool;
}
