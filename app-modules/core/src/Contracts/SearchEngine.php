<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

use Finishing\Core\Search\SearchResults;
use Finishing\Core\Search\SearchType;

/**
 * Site-wide search, behind a contract because the host decides the driver.
 *
 * ADR 24: every capability shared hosting constrains sits behind an interface
 * in `core`, so moving to a VPS is a new driver and a config line rather than
 * a rewrite. There is no Meilisearch on Hostinger (ADR 19), so the shipped
 * driver reads a plain table with portable SQL.
 *
 * Scout is still how a record reaches the index — a model uses its trait and
 * is written on save. This contract is the read side, and it exists because
 * the search page groups four kinds of record in one query, which Scout, one
 * model at a time, cannot answer.
 */
interface SearchEngine
{
    /**
     * @param  SearchType|null  $only  restrict to one tab; null searches all
     * @param  int  $perType  how many hits of each type to return
     */
    public function search(string $query, string $locale, ?SearchType $only = null, int $perType = 10): SearchResults;

    /**
     * Titles to offer while the visitor is still typing.
     *
     * @return list<string>
     */
    public function suggest(string $query, string $locale, int $limit = 6): array;
}
