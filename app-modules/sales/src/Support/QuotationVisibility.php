<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Laravel\Pennant\Feature;

/** Whether customers can open quotations at all. Off until the owner approves the feature. */
final class QuotationVisibility
{
    public const string FEATURE = 'digital-quotations';

    public function isPublic(): bool
    {
        return (bool) Feature::for(null)->active(self::FEATURE);
    }
}
