<?php

declare(strict_types=1);

namespace Finishing\Analytics\Support;

/**
 * A conversion waiting to be announced on the next page.
 *
 * The lead is saved during a POST and the visitor is then redirected, so the
 * only honest place to push `generate_lead` is the page they land on — by
 * which time the row is committed and the reference exists. Flashing it is
 * what carries it across that redirect.
 *
 * Flashed rather than kept: an event pushed twice is a conversion counted
 * twice, and a refresh of the thank-you page must not invent a second lead.
 * Laravel clears a flash after one request, which is exactly the lifetime
 * this needs.
 *
 * It carries no name, phone or email. GA4 forbids personal data, and the
 * company gets nothing from it that the panel does not already hold.
 */
final class Conversion
{
    public const string SESSION_KEY = 'analytics.conversion';

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function flash(array $payload): void
    {
        session()->flash(self::SESSION_KEY, $payload);
    }

    /**
     * The conversion to announce on this request, if any.
     *
     * @return array<string, mixed>|null
     */
    public static function pending(): ?array
    {
        /** @var array<string, mixed>|null $payload */
        $payload = session(self::SESSION_KEY);

        return is_array($payload) && $payload !== [] ? $payload : null;
    }
}
