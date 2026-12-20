<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Seo;

use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Seo\Contracts\SeoSource;

/**
 * The published case studies, for `sitemap-projects.xml` and `llms.txt`.
 *
 * This is the class phase 04 said would be all it took: nothing in the `seo`
 * module changes to gain a whole content type.
 */
final class ProjectSource implements SeoSource
{
    public function type(): string
    {
        return 'projects';
    }

    public function records(): iterable
    {
        foreach (ShowcaseProject::query()->published()->latest('published_at')->cursor() as $project) {
            yield $project;
        }
    }
}
