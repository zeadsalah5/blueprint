<?php

declare(strict_types=1);

namespace Finishing\Seo\Support;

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

    public static function for(bool $indexable): string
    {
        return $indexable ? self::INDEX : self::NOINDEX;
    }
}
