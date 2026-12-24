<?php

declare(strict_types=1);

namespace Finishing\Projects\Policies;

use Finishing\Identity\Policies\RolePolicy;

/** The administrators only: a template shapes every project after it. */
class PhaseTemplatePolicy extends RolePolicy
{
    protected function roles(): array
    {
        return [];
    }
}
