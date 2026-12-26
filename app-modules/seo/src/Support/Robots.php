<?php

declare(strict_types=1);

namespace Finishing\Seo\Support;

use Finishing\Seo\Settings\SeoSettings;
use Throwable;

/**
 * The robots directive a page sends.
 *
 * Collected here because the list of what must never be indexed is a rule
 * from CLAUDE.md, not a per-page decision: drafts, filtered listings, the
 * internal search, the thank-you page and unpublished service x area combos.
 * A page that forgets to say so would be indexed by default, so the engine
 * asks this class rather than letting each template choose.
 */
final class Robots
{
    public const string INDEX = 'index, follow, max-image-preview:large, max-snippet:-1';

    public const string NOINDEX = 'noindex, follow';

    /**
     * A whole deployment that must stay out of search. Stronger than NOINDEX:
     * a preview's links lead only to more of the preview, so there is nothing
     * worth following either.
     */
    public const string BLOCKED = 'noindex, nofollow';

    public static function for(bool $indexable): string
    {
        if (! self::allowsIndexing()) {
            return self::BLOCKED;
        }

        return $indexable ? self::INDEX : self::NOINDEX;
    }

    /**
     * The one switch, set from the panel (`AllowIndexing`). It holds only on
     * the domain it was turned on for, and settings that cannot be read count
     * as no: an error page must not turn into a second error.
     */
    public static function allowsIndexing(): bool
    {
        try {
            $host = app(SeoSettings::class)->indexing_host;
        } catch (Throwable) {
            return false;
        }

        return $host !== null && $host === self::host();
    }

    public static function host(): string
    {
        return strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
    }
}
