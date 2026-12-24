<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Policies\RolePolicy;

/** Case studies. The project manager knows what was built. */
class ShowcaseProjectPolicy extends RolePolicy
{
    /**
     * @return list<StaffRole>
     */
    protected function roles(): array
    {
        return [StaffRole::SeoManager, StaffRole::ContentEditor, StaffRole::ProjectManager];
    }
}
