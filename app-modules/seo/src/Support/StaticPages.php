<?php

declare(strict_types=1);

namespace Finishing\Seo\Support;

use Closure;

/**
 * The public pages that are not a record, by route name.
 *
 * The same idea as `SeoSources`: a module adds its own page, so the sitemap
 * lists it without `seo` knowing the module exists. The condition is asked
 * each time, because a page can be switched off.
 */
final class StaticPages
{
    /** @var array<string, Closure(): bool> */
    private array $pages = [];

    /**
     * @param  Closure(): bool  $isIndexable
     */
    public function register(string $routeName, Closure $isIndexable): void
    {
        $this->pages[$routeName] = $isIndexable;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys(array_filter($this->pages, static fn (Closure $isIndexable): bool => $isIndexable()));
    }
}
