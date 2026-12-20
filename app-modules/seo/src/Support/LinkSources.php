<?php

declare(strict_types=1);

namespace Finishing\Seo\Support;

use Finishing\Seo\Contracts\LinkSource;

/**
 * The register of who contributes to the internal-link graph.
 *
 * A singleton for the same reason `SeoSources` is one: each module adds
 * itself from its own provider, so `seo` rebuilds a graph spanning five
 * content types without naming one of them.
 */
final class LinkSources
{
    /** @var list<LinkSource> */
    private array $sources = [];

    public function register(LinkSource $source): void
    {
        $this->sources[] = $source;
    }

    /**
     * @return list<LinkSource>
     */
    public function all(): array
    {
        return $this->sources;
    }
}
