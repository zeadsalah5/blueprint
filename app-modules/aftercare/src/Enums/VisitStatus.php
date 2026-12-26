<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

enum VisitStatus: string
{
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'محددة',
            self::Completed => 'تمت',
            self::Cancelled => 'اتلغت',
        };
    }
}
