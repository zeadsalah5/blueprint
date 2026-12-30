<?php

declare(strict_types=1);

namespace Finishing\Seo\Data;

use Spatie\LaravelData\Data;

/**
 * Everything the <head> of one page needs, decided in one place.
 *
 * Before this existed each controller assembled its own title by
 * concatenation and no page had a canonical an editor could override. One DTO
 * means the rules — fall back to the record, never advertise a half
 * translation, noindex anything unpublished — are applied the same way on
 * every page, and a new page type gets them by asking rather than by
 * remembering.
 *
 * `graphs` holds already-encoded JSON-LD documents rather than objects: the
 * builders own schema.org's shape, and the view should not be able to change
 * it on the way out.
 */
class SeoData extends Data
{
    /**
     * @param  array<string, string>  $alternates  locale => absolute URL
     * @param  list<string>  $graphs  JSON-LD documents, already encoded
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public string $canonical,
        public string $robots,
        public array $alternates,
        public ?string $image,
        public array $graphs,
        /** What the image shows, when an editor described it. */
        public ?string $imageAlt = null,
        /** @var array<string, string> where the language switch goes: every language the page opens in, translated or not */
        public array $languages = [],
    ) {}

    public function isIndexable(): bool
    {
        return ! str_contains($this->robots, 'noindex');
    }
}
