<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Policies;

use Finishing\Identity\Policies\RolePolicy;

/** The administrators only: a template is a promise the company makes to every customer after it. */
class WarrantyTemplatePolicy extends RolePolicy
{
    protected function roles(): array
    {
        return [];
    }
}
