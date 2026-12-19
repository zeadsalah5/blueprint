<?php

declare(strict_types=1);

namespace Finishing\Seo\Support;

use Finishing\Seo\Contracts\SeoSource;

/**
 * The register of who owns which URLs.
 *
 * A singleton rather than a config array because the list is a runtime fact:
 * each module adds itself from its own service provider, in the order the
 * sitemaps should list them. `seo` therefore builds a sitemap of the whole
 * site without naming a single model from another module (CLAUDE.md).
 *
 * Phase 05 adds projects and posts by writing one class and one line.
 */
final class SeoSources
{
    /** @var array<string, SeoSource> keyed by type, so a module registering twice replaces itself */
    private array $sources = [];

    public function register(SeoSource $source): void
    {
        $this->sources[$source->type()] = $source;
    }

    /**
     * @return list<SeoSource>
     */
    public function all(): array
    {
        return array_values($this->sources);
    }

    public function get(string $type): ?SeoSource
    {
        return $this->sources[$type] ?? null;
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys($this->sources);
    }
}
