<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

/** What decided whether a request is covered. */
enum CoverageBasis: string
{
    case InWarranty = 'in_warranty';
    case Expired = 'expired';
    case NotListed = 'not_listed';
    case NoWarranty = 'no_warranty';
    case Office = 'office';

    public function label(): string
    {
        return match ($this) {
            self::InWarranty => 'البند لسه في الضمان',
            self::Expired => 'ضمان البند انتهى',
            self::NotListed => 'مش من بنود الضمان',
            self::NoWarranty => 'مفيش شهادة ضمان',
            self::Office => 'قرار الإدارة',
        };
    }
}
