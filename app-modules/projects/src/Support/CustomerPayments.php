<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Finishing\Core\Enums\PanelFeature;
use Laravel\Pennant\Feature;

/** Whether customers see requests and receipts, and are written to about them. Staff record payments either way. */
final class CustomerPayments
{
    public const string FEATURE = 'customer-payments';

    public static function isSwitchedOn(): bool
    {
        return Feature::for(null)->active(self::FEATURE);
    }

    /** They read all of it in the portal, so a closed portal closes this too. */
    public static function areOpen(): bool
    {
        return self::isSwitchedOn() && PanelFeature::ClientPortal->isOpen();
    }
}
