<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Full-text search across the public content types.
 *
 * ADR 18/24: shared hosting gives MySQL only, so there is no pgvector and no
 * Meilisearch. The MySQL FULLTEXT driver implements this interface (phase 05).
 * A VPS could later bind a Meilisearch or pgvector driver with no change to
 * callers.
 */
interface SearchEngine
{
    /**
     * Search one or more content types in a given locale.
     *
     * @param  string  $query  Raw user query; implementations sanitise it.
     * @param  list<string>  $types  e.g. ['service', 'project', 'post', 'area']. Empty means all.
     * @param  string  $locale  'ar' or 'en'.
     * @return array<string, list<array{id: int, ulid: string, title: string, url: string, excerpt: string}>>
     *                                                                                                        Results grouped by type, in relevance order.
     */
    public function search(string $query, array $types = [], string $locale = 'ar', int $perType = 5): array;

    /**
     * Queue a model for (re)indexing. Called on publish.
     */
    public function index(object $model): void;

    /**
     * Remove a model from the index. Called on unpublish or delete.
     */
    public function forget(object $model): void;
}
