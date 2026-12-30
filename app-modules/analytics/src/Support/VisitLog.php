<?php

declare(strict_types=1);

namespace Finishing\Analytics\Support;

use Laravel\Pennant\Feature;

/**
 * The switch for the whole visit log: recording and the panel's page.
 *
 * Closed until the published privacy policy says that addresses and pages are
 * kept, and for how long (ADR 167).
 */
final class VisitLog
{
    public const string FEATURE = 'visit-log';

    /** The session key holding the last channel, which a call or a WhatsApp click is credited to. */
    public const string CHANNEL_KEY = 'visits.channel';

    public const int KEEP_DAYS = 90;

    public static function isOn(): bool
    {
        return (bool) Feature::for(null)->active(self::FEATURE);
    }
}
