<?php

declare(strict_types=1);

namespace Finishing\Seo\Contracts;

use Finishing\Core\Contracts\HasSeo;

/**
 * A module's offer of the URLs it owns.
 *
 * The sitemaps, `llms.txt` and the internal-link generator all need to know
 * every public URL on the site, and `seo` may not import a catalog or content
 * model to find out (CLAUDE.md). So each module registers one of these and
 * answers for itself.
 *
 * `catalog` registers services, areas and landing pages today. When
 * `portfolio` and `content` arrive in phase 05 they add projects and posts by
 * writing one class each — nothing in this module changes.
 */
interface SeoSource
{
    /**
     * The sitemap this source's URLs belong in: `services`, `areas`,
     * `landings`, `projects`, `posts`. One file per type, as
     * docs/blueprint.md section 5 requires.
     */
    public function type(): string;

    /**
     * Every indexable record of this type.
     *
     * Returns the models themselves — each one a `HasSeo`, which is all the
     * consumer needs — and returns them lazily, so a site with ten thousand
     * pages builds its sitemap without holding them all in memory.
     *
     * @return iterable<HasSeo>
     */
    public function records(): iterable;
}
