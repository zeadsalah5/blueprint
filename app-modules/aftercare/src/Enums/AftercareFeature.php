<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

use Laravel\Pennant\Feature;

/** Both stay closed until the owner opens them. Staff can work either way. */
enum AftercareFeature: string
{
    /** Warranties and maintenance in the portal, and every email to customers about them. */
    case Aftercare = 'aftercare';

    case ReviewRequests = 'review-requests';

    public function isOn(): bool
    {
        return Feature::for(null)->active($this->value);
    }
}
