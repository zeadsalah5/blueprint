<?php

declare(strict_types=1);

namespace Finishing\Crm\Support;

use Finishing\Core\Support\Locales;
use Finishing\Crm\Models\Lead;
use Illuminate\Support\Facades\URL;

/**
 * The signed link a visitor is redirected to once their lead commits.
 *
 * Signed so the reference cannot be found by guessing a URL, and temporary so
 * a link left in a shared browser history stops showing anything after a
 * while. Half an hour is long enough to read a reference down a phone and
 * short enough that the tab is closed by the time it matters.
 *
 * The ULID is the parameter, never the id: a sequential number in a URL would
 * tell anyone how many enquiries the company has had this month.
 */
final class ThankYouLink
{
    private const int MINUTES = 30;

    public static function for(Lead $lead, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return URL::temporarySignedRoute(
            $locale.'.thank-you',
            now()->addMinutes(self::MINUTES),
            ['lead' => $lead->ulid],
        );
    }

    /**
     * The same link for a locale the caller names explicitly, validated
     * against the locales the site actually serves so a typo cannot produce a
     * route-not-found at submit time — the worst possible moment.
     */
    public static function forLocale(Lead $lead, string $locale): string
    {
        if (! in_array($locale, Locales::SUPPORTED, true)) {
            $locale = Locales::DEFAULT;
        }

        return self::for($lead, $locale);
    }
}
