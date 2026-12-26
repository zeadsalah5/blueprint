<?php

declare(strict_types=1);

namespace Finishing\Pricing\Contracts;

use Carbon\CarbonImmutable;
use Finishing\Pricing\Data\AcceptedOffer;

/** What customers really agreed to pay. `sales` answers; nothing here knows how. */
interface AcceptedOffers
{
    /** @return list<AcceptedOffer> Whole units only, one for each customer: their latest. */
    public function between(CarbonImmutable $from, CarbonImmutable $until): array;
}
