<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

enum WarrantyStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Issued => 'صادرة',
            self::Cancelled => 'ملغية',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Issued => 'success',
            self::Cancelled => 'gray',
        };
    }
}
