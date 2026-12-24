<?php

declare(strict_types=1);

namespace Finishing\Pricing\Enums;

/** The places the form offers. */
enum AuditLocation: string
{
    case FifthSettlement = 'fifth_settlement';
    case Madinaty = 'madinaty';
    case NewCapital = 'new_capital';
    case SheikhZayed = 'sheikh_zayed';
    case SixthOctober = 'sixth_october';
    case Maadi = 'maadi';
    case NasrCity = 'nasr_city';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return (string) __('auditor.place.'.$this->value, locale: $locale);
    }
}
