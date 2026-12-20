<?php

declare(strict_types=1);

namespace Finishing\Core\Search\Engines;

use Finishing\Core\Contracts\SearchableRecord;
use Finishing\Core\Models\SearchDocument;
use Finishing\Core\Support\Locales;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Laravel\Scout\Builder;
use Laravel\Scout\Engines\Engine;

/**
 * Scout, writing to and reading from `search_documents`.
 *
 * Scout's own database engine queries the model's table with `LIKE` over the
 * columns it is told about. Here those columns are translatable JSON, so it
 * would match the other language and the JSON keys — and nothing would be
 * grouped across models. This engine keeps Scout's API (`Post::search(...)`,
 * `scout:import`, automatic syncing on save) over an index that is one plain
 * row per record per locale.
 *
 * The matching is `LIKE`, not `MATCH … AGAINST`: a full-text index is MySQL
 * family syntax and ADR 25 allows only portable SQL. At this site's size the
 * difference is unmeasurable, and the engine is the single place to change if
 * that stops being true.
 */
final class SearchDocumentEngine extends Engine
{
    /**
     * @param  EloquentCollection<int, Model>  $models
     */
    public function update($models): void
    {
        if ($models->isEmpty()) {
            return;
        }

        foreach ($models as $model) {
            if (! $model instanceof SearchableRecord) {
                continue;
            }

            // A record that may not be served publicly must not be findable
            // through the search box either, so an unpublished one is removed
            // from the index rather than written to it.
            if (! $model->isSeoIndexable()) {
                $this->forget($model);

                continue;
            }

            foreach (Locales::SUPPORTED as $locale) {
                $this->writeDocument($model, $locale);
            }
        }
    }

    /**
     * @param  EloquentCollection<int, Model>  $models
     */
    public function delete($models): void
    {
        foreach ($models as $model) {
            $this->forget($model);
        }
    }

    /**
     * @param  Builder<Model>  $builder
     * @return Collection<int, SearchDocument>
     */
    public function search(Builder $builder): Collection
    {
        return $this->query($builder)->get();
    }

    /**
     * @param  Builder<Model>  $builder
     * @return Collection<int, SearchDocument>
     */
    public function paginate(Builder $builder, $perPage, $page): Collection
    {
        return $this->query($builder)
            ->forPage((int) $page, (int) $perPage)
            ->get();
    }

    /**
     * @param  Collection<int, SearchDocument>  $results
     * @return Collection<int, int>
     */
    public function mapIds($results): Collection
    {
        return $results->pluck('searchable_id')->map(static fn ($id): int => (int) $id)->values();
    }

    /**
     * @param  Builder<Model>  $builder
     * @param  Collection<int, SearchDocument>  $results
     * @return EloquentCollection<int, Model>
     */
    public function map(Builder $builder, $results, $model): EloquentCollection
    {
        $ids = $this->mapIds($results)->all();

        if ($ids === []) {
            return $model->newCollection();
        }

        $order = array_flip($ids);

        // `whereKey`, not Scout's `getScoutModelsByIds`: that method lives on
        // the Searchable trait, which cannot be named in a type, and this
        // engine indexes by the primary key anyway — `writeDocument` stores
        // `getKey()`, so the two always agree.
        /** @var EloquentCollection<int, Model> $found */
        $found = $model->newQuery()->whereKey($ids)->get();

        // The index's ranking is the order of `$ids`; the database returns
        // the rows in its own, so it is restored here.
        return $found
            ->sortBy(static fn (Model $one): int => $order[$one->getKey()] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * @param  Builder<Model>  $builder
     * @param  Collection<int, SearchDocument>  $results
     * @return LazyCollection<int, Model>
     */
    public function lazyMap(Builder $builder, $results, $model): LazyCollection
    {
        return LazyCollection::make($this->map($builder, $results, $model)->all());
    }

    /**
     * @param  Collection<int, SearchDocument>  $results
     */
    public function getTotalCount($results): int
    {
        return $results->count();
    }

    public function flush($model): void
    {
        SearchDocument::query()
            ->where('searchable_type', $model->getMorphClass())
            ->delete();
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function createIndex($name, array $options = []): void
    {
        // The index is a table the migration already made; there is nothing
        // per-model to create. Scout calls this from `scout:index`, which this
        // driver does not need.
    }

    public function deleteIndex($name): void
    {
        // Same: an index here is rows, and `flush` is what removes them.
    }

    /**
     * Rows matching the query, best title match first.
     *
     * @param  Builder<Model>  $builder
     * @return \Illuminate\Database\Eloquent\Builder<SearchDocument>
     */
    private function query(Builder $builder): \Illuminate\Database\Eloquent\Builder
    {
        $model = $builder->model;
        $term = trim($builder->query);
        $locale = app()->getLocale();

        $query = SearchDocument::query()
            ->where('searchable_type', $model->getMorphClass())
            ->where('locale', $locale);

        if ($term !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

            $query->where(static function ($inner) use ($like): void {
                $inner->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('body', 'like', $like);
            });

            // A word in the title beats the same word buried in the body.
            $query->orderByRaw('case when title like ? then 0 else 1 end', [$like]);
        }

        return $query->orderBy('title');
    }

    private function writeDocument(SearchableRecord&Model $model, string $locale): void
    {
        $title = trim($model->seoFallbackTitle($locale));

        // No title in this language means no page worth finding in it: the
        // hreflang rule already refuses to advertise such a URL.
        if ($title === '') {
            SearchDocument::query()
                ->where('searchable_type', $model->getMorphClass())
                ->where('searchable_id', $model->getKey())
                ->where('locale', $locale)
                ->delete();

            return;
        }

        SearchDocument::query()->updateOrCreate(
            [
                'searchable_type' => $model->getMorphClass(),
                'searchable_id' => $model->getKey(),
                'locale' => $locale,
            ],
            [
                'type' => $model->searchType(),
                'title' => mb_substr($title, 0, 255),
                'excerpt' => $this->trimmed($model->seoFallbackDescription($locale), 500),
                'body' => $model->searchBody($locale),
                'url' => lroute($model->seoRouteName(), $model->seoRouteParameters(), $locale),
            ],
        );
    }

    private function forget(Model $model): void
    {
        SearchDocument::query()
            ->where('searchable_type', $model->getMorphClass())
            ->where('searchable_id', $model->getKey())
            ->delete();
    }

    private function trimmed(?string $value, int $length): ?string
    {
        $value = $value === null ? null : trim($value);

        return ($value === null || $value === '') ? null : mb_substr($value, 0, $length);
    }
}
