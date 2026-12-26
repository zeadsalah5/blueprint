<?php

declare(strict_types=1);

namespace Finishing\Notifications\Enums;

use Laravel\Pennant\Feature;

enum NotificationFeature: string
{
    /** The messages customers did not get before, and the list of them in the portal. */
    case CustomerMessages = 'customer-messages';

    public function isOn(): bool
    {
        return Feature::for(null)->active($this->value);
    }
}
