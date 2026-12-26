<?php

declare(strict_types=1);

namespace Finishing\Notifications\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Policies\RolePolicy;

class MessageLogPolicy extends RolePolicy
{
    protected function roles(): array
    {
        return [StaffRole::SalesManager];
    }
}
