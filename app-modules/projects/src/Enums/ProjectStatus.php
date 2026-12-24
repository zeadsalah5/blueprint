<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** Phase 10 adds the statuses of the work itself. */
enum ProjectStatus: string
{
    case Planned = 'planned';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'لسه ما بدأش',
        };
    }
}
