<?php

declare(strict_types=1);

namespace Finishing\Pricing\Enums;

/** The finishing level asked for. The value is also its multiplier's key. */
enum AuditTier: string
{
    case Lux = 'lux';
    case SuperLux = 'super_lux';
    case UltraLux = 'ultra_lux';

    public function label(?string $locale = null): string
    {
        return (string) __('auditor.tier.'.$this->value, locale: $locale);
    }
}
