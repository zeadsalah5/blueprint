<?php

declare(strict_types=1);

namespace Finishing\Projects\Contracts;

use Finishing\Projects\Data\FieldProjectData;

/** The projects one supervisor works on, as their phone keeps them. */
interface FieldProjects
{
    /**
     * @return list<FieldProjectData>
     */
    public function forUser(int $userId): array;
}
