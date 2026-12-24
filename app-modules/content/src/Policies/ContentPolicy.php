<?php

declare(strict_types=1);

namespace Finishing\Content\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Policies\RolePolicy;

/** Articles, their categories and their authors. */
class ContentPolicy extends RolePolicy
{
    /**
     * @return list<StaffRole>
     */
    protected function roles(): array
    {
        return [StaffRole::SeoManager, StaffRole::ContentEditor];
    }
}
