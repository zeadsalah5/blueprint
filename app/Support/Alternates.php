<?php

declare(strict_types=1);

namespace App\Support;

use Finishing\Core\Support\Locales;

/**
 * Builds the hreflang pairs a page may publish.
 *
 * The rule from the phase brief: **a pair only when both translations are
 * published.** A record with an Arabic name and no English one would otherwise
 * advertise an English URL that serves Arabic text, which Google treats as a
 * mismatch and a visitor reads as a broken site.
 *
 * Slugs are shared across locales (ADR 26), so an alternate is the same path
 * under the other locale's prefix and never a second lookup.
 */
final class Alternates
{
    /**
     * A route that exists in every locale by definition — an index page.
     *
     * @param  array<string, mixed>|string|int  $parameters
     * @return array<string, string>
     */
    public static function forRoute(string $name, array|string|int $parameters = []): array
    {
        $out = [];

        foreach (Locales::SUPPORTED as $locale) {
            $out[$locale] = lroute($name, $parameters, $locale);
        }

        return $out;
    }

    /**
     * A record's page: published only for the locales whose translation is
     * actually filled in.
     *
     * @param  array<string, mixed>|string|int  $parameters
     * @param  array<string, string|null>  $translations  the field that decides it, usually `name`
     * @return array<string, string>
     */
    public static function forTranslatable(string $name, array|string|int $parameters, array $translations): array
    {
        $present = [];

        foreach (Locales::SUPPORTED as $locale) {
            $value = $translations[$locale] ?? null;

            if (is_string($value) && trim($value) !== '') {
                $present[] = $locale;
            }
        }

        // One language is not a pair. With nothing to point at, the page
        // publishes no alternate at all rather than pointing at itself.
        if (count($present) < 2) {
            return [];
        }

        $out = [];

        foreach ($present as $locale) {
            $out[$locale] = lroute($name, $parameters, $locale);
        }

        return $out;
    }
}
