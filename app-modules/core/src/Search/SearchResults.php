<?php

declare(strict_types=1);

namespace Finishing\Core\Search;

/**
 * Every hit for one query, with the per-type counts the tabs show.
 *
 * The counts are of the whole result set, not of the page: the board's tabs
 * read "الخدمات 4", which has to be true even when the list below is cut to
 * the first ten.
 */
final class SearchResults
{
    /**
     * @param  list<SearchHit>  $hits
     * @param  array<string, int>  $counts  keyed by SearchType value
     */
    public function __construct(
        public readonly array $hits,
        public readonly array $counts,
        public readonly int $total,
    ) {}

    public static function empty(): self
    {
        return new self([], [], 0);
    }

    /**
     * The hits of one type, in the order the engine returned them.
     *
     * @return list<SearchHit>
     */
    public function ofType(SearchType $type): array
    {
        return array_values(array_filter(
            $this->hits,
            static fn (SearchHit $hit): bool => $hit->type === $type,
        ));
    }

    public function countOf(SearchType $type): int
    {
        return $this->counts[$type->value] ?? 0;
    }
}
