<?php

declare(strict_types=1);

namespace Finishing\Core\Enums;

use Laravel\Pennant\Feature;

/** The two panels that stay closed until the owner opens them. */
enum PanelFeature: string
{
    case ClientPortal = 'client-portal';
    case FieldApp = 'field-app';

    public function isOpen(): bool
    {
        return Feature::for(null)->active($this->value);
    }
}
