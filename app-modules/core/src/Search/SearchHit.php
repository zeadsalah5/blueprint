<?php

declare(strict_types=1);

namespace Finishing\Core\Search;

use Spatie\LaravelData\Data;

/**
 * One result, already resolved to what the page renders.
 *
 * The search page may not load four sets of models to draw a list, so a hit
 * carries its own title, excerpt and URL. That is also what lets one query
 * return every type at once — the thing Scout cannot do, because it searches
 * one model at a time.
 */
final class SearchHit extends Data
{
    public function __construct(
        public SearchType $type,
        public string $title,
        public string $excerpt,
        public string $url,
        /** The record behind it, for a caller that needs more than the above. */
        public string $modelType,
        public int $modelId,
    ) {}
}
