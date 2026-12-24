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

    /**
     * A whole deployment that must stay out of search. Stronger than NOINDEX:
     * a preview's links lead only to more of the preview, so there is nothing
     * worth following either.
     */
    public const string BLOCKED = 'noindex, nofollow';

    public static function for(bool $indexable): string
    {
        if (self::environmentBlocksIndexing()) {
            return self::BLOCKED;
        }

        return $indexable ? self::INDEX : self::NOINDEX;
    }

    /**
     * Whether this deployment is one nothing should index at all - the
     * preview site, a staging copy. See config/seo.php.
     */
    public static function environmentBlocksIndexing(): bool
    {
        return (bool) config('seo.block_indexing', false);
    }
}
