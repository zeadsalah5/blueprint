<?php

declare(strict_types=1);

namespace Finishing\Notifications\Contracts;

use Finishing\Notifications\Data\OutgoingMessage;

/** How every module writes to a customer. Which ways it goes is not the module's business. */
interface CustomerMessages
{
    /** @return bool Whether an email is on its way. False when there is no address, or they asked for none. */
    public function send(OutgoingMessage $message): bool;
}
