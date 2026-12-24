<?php

declare(strict_types=1);

namespace Finishing\Identity\Support;

use Finishing\Core\Support\MailReadiness;
use Finishing\Identity\Contracts\CustomerCodeSender;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Notifications\CustomerLoginCodeMail;

final class EmailCodeSender implements CustomerCodeSender
{
    public function __construct(private readonly MailReadiness $mail) {}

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
        return $this->mail->isReady();
    }
}
