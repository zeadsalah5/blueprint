<?php

declare(strict_types=1);

namespace Finishing\Seo\Data;

use Finishing\Core\Contracts\HasSeo;

/**
 * What a page tells the SEO engine about itself.
 *
 * A plain readonly class rather than a `spatie/laravel-data` DTO on purpose:
 * it carries an Eloquent model, which a serialisable DTO should never do.
 * Nothing sends this over a boundary — it goes from a controller to one
 * Action in the same request and is gone.
 *
 * A page gives whichever of these it has. `forRecord()` is the common case —
 * a service, an area, a landing page — and `forIndex()` covers the pages that
 * are not one record, like the services directory.
 */
final class SeoPageContext
{
    /**
     * @param  array<string, string>  $alternates  locale => absolute URL
     * @param  list<array{name: string, url: string|null}>  $crumbs  the current page last
     * @param  list<array<string, mixed>>  $graphs  extra JSON-LD, already built
     */
    public function __construct(
        public readonly ?HasSeo $record = null,
        public readonly ?string $title = null,
        public readonly ?string $description = null,
        public readonly array $alternates = [],
        public readonly array $crumbs = [],
        public readonly array $graphs = [],
        public readonly ?string $canonical = null,
        /** False forces noindex regardless of the record: search, filters, thank-you. */
        public readonly bool $indexable = true,
        /** The homepage carries the full Organization and WebSite graphs; inner pages do not repeat them. */
        public readonly bool $withBusiness = false,
        /** @var list<string> the places the company works in, for the business graph */
        public readonly array $areasServed = [],
    ) {}

    /**
     * @param  array<string, string>  $alternates
     * @param  list<array{name: string, url: string|null}>  $crumbs
     * @param  list<array<string, mixed>>  $graphs
     */
    public static function forRecord(
        HasSeo $record,
        array $alternates = [],
        array $crumbs = [],
        array $graphs = [],
        ?bool $indexable = null,
        ?string $title = null,
    ): self {
        return new self(
            record: $record,
            title: $title,
            alternates: $alternates,
            crumbs: $crumbs,
            graphs: $graphs,
            // The record's own answer, unless the caller knows this locale
            // has nothing to show. A service x area page published on its
            // Arabic intro still serves an English URL with no prose in it,
            // and that URL is an unpublished combo as far as the SEO rules
            // are concerned — it must not say "index".
            indexable: $indexable ?? $record->isSeoIndexable(),
        );
    }

    /**
     * @param  array<string, string>  $alternates
     * @param  list<array{name: string, url: string|null}>  $crumbs
     * @param  list<array<string, mixed>>  $graphs
     * @param  list<string>  $areasServed
     */
    public static function forIndex(
        string $title,
        ?string $description = null,
        array $alternates = [],
        array $crumbs = [],
        array $graphs = [],
        bool $withBusiness = false,
        bool $indexable = true,
        ?string $canonical = null,
        array $areasServed = [],
    ): self {
        return new self(
            title: $title,
            description: $description,
            alternates: $alternates,
            crumbs: $crumbs,
            graphs: $graphs,
            canonical: $canonical,
            indexable: $indexable,
            withBusiness: $withBusiness,
            areasServed: $areasServed,
        );
    }
}
