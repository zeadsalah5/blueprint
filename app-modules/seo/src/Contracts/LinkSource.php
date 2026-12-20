<?php

declare(strict_types=1);

namespace Finishing\Seo\Contracts;

use Finishing\Seo\Actions\RebuildInternalLinks;
use Finishing\Seo\Data\LinkPair;

/**
 * A module's contribution to the internal-link graph.
 *
 * The same inversion as `SeoSource`, for the same reason: the graph has to
 * span services, areas, landing pages, projects and articles, and `seo` may
 * import none of their models. Each module yields its own pairs and `seo`
 * writes them.
 *
 * Phase 04 built this graph for the catalogue alone, inside a catalog Action.
 * Projects and articles could not be added there without catalog importing
 * two modules that depend on it, so the orchestration moved here and catalog
 * became one source among three.
 *
 * @see RebuildInternalLinks
 */
interface LinkSource
{
    /**
     * Every generated link this module owns.
     *
     * Lazily, because a site with thousands of pages should not hold its
     * whole link graph in memory to write it.
     *
     * @return iterable<LinkPair>
     */
    public function pairs(): iterable;
}
