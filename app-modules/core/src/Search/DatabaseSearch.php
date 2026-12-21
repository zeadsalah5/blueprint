<?php

declare(strict_types=1);

namespace Finishing\Core\Search;

use Finishing\Core\Contracts\SearchEngine;
use Finishing\Core\Models\SearchDocument;
use Illuminate\Database\Eloquent\Builder;

/**
 * The read side of the search page: one query over `search_documents`.
 *
 * Scout answers "which posts match this", one model at a time. The page asks
 * "what on this site matches this, grouped by kind, with a count per tab" —
 * so it reads the index directly. Both write through the same engine, so the
 * two can never disagree about what is published.
 *
 * `LIKE` rather than `MATCH … AGAINST` for the reason given on the engine:
 * ADR 25 allows only portable SQL.
 */
final class DatabaseSearch implements SearchEngine
{
    public function search(string $query, string $locale, ?SearchType $only = null, int $perType = 10): SearchResults
    {
        $term = trim($query);

        if (mb_strlen($term) < 2) {
            return SearchResults::empty();
        }

        $counts = $this->matching($term, $locale)
            ->toBase()
            ->selectRaw('type, count(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type')
            ->map(static fn ($count): int => (int) $count)
            ->all();

        $total = array_sum($counts);

        // Each tab gets its own page of hits, so one plentiful type cannot
        // crowd the others out of the "all" list.
        $types = $only instanceof SearchType ? [$only] : SearchType::cases();

        $hits = [];

        foreach ($types as $type) {
            if (($counts[$type->value] ?? 0) === 0) {
                continue;
            }

            foreach ($this->ranked($term, $locale)->where('type', $type)->limit($perType)->get() as $row) {
                $hits[] = new SearchHit(
                    type: $row->type,
                    title: $row->title,
                    excerpt: $row->excerpt ?? '',
                    url: $row->url,
                    modelType: $row->searchable_type,
                    modelId: $row->searchable_id,
                );
            }
        }

        return new SearchResults(
            hits: $hits,
            counts: array_map(static fn ($c): int => (int) $c, $counts),
            total: (int) $total,
        );
    }

    /**
     * @return list<string>
     */
    public function suggest(string $query, string $locale, int $limit = 6): array
    {
        $term = trim($query);

        if (mb_strlen($term) < 2) {
            return [];
        }

        /** @var list<string> $titles */
        $titles = SearchDocument::query()
            ->where('locale', $locale)
            ->where('title', 'like', $this->like($term))
            ->orderBy('title')
            ->limit($limit)
            ->pluck('title')
            ->map(static fn (mixed $title): string => (string) $title)
            ->unique()
            ->values()
            ->all();

        return $titles;
    }

    /**
     * The rows that match, in no particular order.
     *
     * Deliberately unordered: the counts query groups these by type, and
     * MySQL's `only_full_group_by` rejects an ORDER BY on a column that is
     * neither grouped nor aggregated. MariaDB allows it, so an ordering here
     * would pass every local test and fail in production — the exact class of
     * difference ADR 25 exists to keep out. Ordering belongs to `ranked()`,
     * which is the query that returns rows rather than counts.
     *
     * @return Builder<SearchDocument>
     */
    private function matching(string $term, string $locale): Builder
    {
        $like = $this->like($term);

        return SearchDocument::query()
            ->where('locale', $locale)
            ->where(static function (Builder $inner) use ($like): void {
                $inner->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('body', 'like', $like);
            });
    }

    /**
     * The matching rows, best title match first.
     *
     * @return Builder<SearchDocument>
     */
    private function ranked(string $term, string $locale): Builder
    {
        // A word in the title beats the same word buried in the body.
        return $this->matching($term, $locale)
            ->orderByRaw('case when title like ? then 0 else 1 end', [$this->like($term)])
            ->orderBy('title');
    }

    /**
     * The visitor's text as a LIKE pattern, with its wildcards neutered so a
     * query of "100%" searches for "100%" and not for everything.
     */
    private function like(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
    }
}
