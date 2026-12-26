<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

enum Coverage: string
{
    case Covered = 'covered';
    case Paid = 'paid';

    public function label(): string
    {
        return $this === self::Covered ? 'داخل الضمان' : 'بفلوس';
    }

    public function color(): string
    {
        return $this === self::Covered ? 'success' : 'warning';
    }
}
