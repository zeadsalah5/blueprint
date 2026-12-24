<?php

declare(strict_types=1);

namespace Finishing\Seo\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Policies\RolePolicy;

/** Redirects and keywords. A wrong redirect takes a page offline. */
class SeoPolicy extends RolePolicy
{
    /**
     * @return list<StaffRole>
     */
    protected function roles(): array
    {
        return [StaffRole::SeoManager];
    }
}
