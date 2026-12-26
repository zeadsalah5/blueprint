<?php

declare(strict_types=1);

namespace Finishing\Notifications\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** A time as the reader says it: their language, Cairo's clock. */
final class DateWords
{
    public static function of(CarbonInterface $at, string $locale, string $format): string
    {
        $local = Carbon::instance($at)->setTimezone('Africa/Cairo');
        $local->locale($locale);

        return $local->translatedFormat($format);
    }
}
