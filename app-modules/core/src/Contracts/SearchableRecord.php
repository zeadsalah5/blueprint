<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

use Finishing\Core\Search\SearchType;

/**
 * A record the site search may return.
 *
 * It extends `HasSeo` rather than repeating it: a searchable record is by
 * definition one with a public URL, a title and a description per locale, and
 * a flag saying whether it may be served at all — which is exactly what
 * `HasSeo` already promises. Only two things are genuinely new, so only two
 * methods are added.
 *
 * `isSeoIndexable()` doubles as the index gate. A draft must not be findable
 * through the search box any more than through Google, and one flag means the
 * two can never drift apart.
 */
interface SearchableRecord extends HasSeo
{
    /** Which tab on the search page this record belongs under. */
    public function searchType(): SearchType;

    /**
     * The record's text, flattened to one plain string per locale.
     *
     * Plain text, not JSON and not HTML: the index is matched with portable
     * SQL (ADR 25), and a `LIKE` over a translatable JSON column would match
     * the other language's words and the key names besides.
     */
    public function searchBody(string $locale): string;
}
