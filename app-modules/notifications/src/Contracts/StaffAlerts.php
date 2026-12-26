<?php

declare(strict_types=1);

namespace Finishing\Notifications\Contracts;

use Finishing\Identity\Models\User;

/** The bell in the panel. */
interface StaffAlerts
{
    /** @param iterable<User> $people */
    public function tell(iterable $people, string $title, ?string $body = null, ?string $url = null): void;
}
