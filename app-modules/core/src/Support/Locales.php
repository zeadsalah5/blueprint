<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

/**
 * The two locales the public site speaks, and the direction each one reads in.
 *
 * Arabic is the default and is served at the root; English lives under /en/
 * (docs/design/README.md). The design spec showed /{locale}/… for both, but a
 * locale segment in front of the Arabic URLs would have meant either a
 * redirect on every visit from Egypt or two canonical paths for the same page.
 *
 * Slugs are shared, not translated (ADR 26): /areas/maadi and /en/areas/maadi
 * are the same record, which is what lets a unique index exist and keeps a
 * slug change to one redirect row.
 */
final class Locales
{
    public const string DEFAULT = 'ar';

    /** @var list<string> */
    public const array SUPPORTED = ['ar', 'en'];

    /** The URL prefix a locale is served under; the default has none. */
    public static function prefix(string $locale): string
    {
        return $locale === self::DEFAULT ? '' : $locale;
    }

    public static function isSupported(string $locale): bool
    {
        return in_array($locale, self::SUPPORTED, true);
    }

    public static function direction(string $locale): string
    {
        return $locale === 'ar' ? 'rtl' : 'ltr';
    }

    public static function isRtl(string $locale): bool
    {
        return self::direction($locale) === 'rtl';
    }

    /**
     * The locale the language switch offers. With exactly two locales this is
     * unambiguous; a third would make it a list instead.
     */
    public static function other(string $locale): string
    {
        return $locale === self::DEFAULT ? 'en' : self::DEFAULT;
    }

    /** The BCP 47 tag for hreflang and <html lang>: Egyptian Arabic, plain English. */
    public static function tag(string $locale): string
    {
        return $locale === 'ar' ? 'ar-EG' : 'en';
    }
}
