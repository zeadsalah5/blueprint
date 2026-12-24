<?php

declare(strict_types=1);

namespace Finishing\Catalog\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Policies\RolePolicy;

/** Materials carry prices, so the sales manager keeps them too. */
class MaterialPolicy extends RolePolicy
{
    /**
     * @return list<StaffRole>
     */
    protected function roles(): array
    {
        return [StaffRole::SeoManager, StaffRole::ContentEditor, StaffRole::SalesManager];
    }
}
