<?php

declare(strict_types=1);

namespace Finishing\Catalog\Seo;

use Finishing\Catalog\Models\Area;
use Finishing\Seo\Contracts\SeoSource;

/**
 * The areas the company has switched on.
 *
 * Governorates are skipped: they have no page of their own — the areas index
 * lists them — and a sitemap entry for a URL that 404s is worse than none.
 */
final class AreaSource implements SeoSource
{
    public function type(): string
    {
        return 'areas';
    }

    public function records(): iterable
    {
        $query = Area::query()
            ->active()
            ->whereNotNull('parent_id')
            ->orderBy('sort');

        foreach ($query->cursor() as $area) {
            yield $area;
        }
    }
}
