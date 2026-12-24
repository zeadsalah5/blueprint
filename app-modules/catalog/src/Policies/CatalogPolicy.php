<?php

declare(strict_types=1);

namespace Finishing\Catalog\Policies;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Policies\RolePolicy;

/** Services, areas and landing pages: what the public site says the company does. */
class CatalogPolicy extends RolePolicy
{
    /**
     * @return list<StaffRole>
     */
    protected function roles(): array
    {
        return [StaffRole::SeoManager, StaffRole::ContentEditor];
    }
}
