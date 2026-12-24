<?php

declare(strict_types=1);

namespace Finishing\Projects\Field;

use Finishing\Projects\Contracts\FieldProjects;

/** Until projects exist (they arrive with a signed contract, phase 09). */
final class NoFieldProjects implements FieldProjects
{
    public function forUser(int $userId): array
    {
        return [];
    }
}
