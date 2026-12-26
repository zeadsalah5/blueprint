<?php

declare(strict_types=1);

namespace Finishing\Projects\Field;

use Carbon\CarbonImmutable;

/** When something happened by the phone's clock, unless that clock is plainly wrong. */
final class PhoneClock
{
    /** A phone may have been without a connection for a while, but not for ever. */
    private const int OLDEST_DAYS = 14;

    public static function read(mixed $at): CarbonImmutable
    {
        $now = CarbonImmutable::now();
        $time = is_string($at) ? CarbonImmutable::parse($at)->utc() : $now;

        return $time->greaterThan($now) || $time->lessThan($now->subDays(self::OLDEST_DAYS)) ? $now : $time;
    }
}
