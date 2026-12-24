<?php

declare(strict_types=1);

namespace Finishing\Pricing\Enums;

/** How a competing quote compares with our cost-plus total. */
enum QuoteRisk: string
{
    case HighRisk = 'HIGH_RISK';
    case FairRange = 'FAIR_RANGE';
    case Overpriced = 'OVERPRICED';

    public function label(?string $locale = null): string
    {
        return (string) __('auditor.risk.'.$this->value, locale: $locale);
    }
}
