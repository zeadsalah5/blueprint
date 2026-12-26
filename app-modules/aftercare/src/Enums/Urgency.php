<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

enum Urgency: string
{
    case Normal = 'normal';
    case Urgent = 'urgent';

    public function label(): string
    {
        return $this === self::Urgent ? 'مستعجل' : 'عادي';
    }

    public function color(): string
    {
        return $this === self::Urgent ? 'danger' : 'gray';
    }
}
