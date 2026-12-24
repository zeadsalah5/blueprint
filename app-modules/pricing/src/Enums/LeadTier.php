<?php

declare(strict_types=1);

namespace Finishing\Pricing\Enums;

/** How promising the visitor looks, for sales and for the ad platforms. */
enum LeadTier: string
{
    case HighIntent = 'high_intent';
    case Standard = 'standard';
}
