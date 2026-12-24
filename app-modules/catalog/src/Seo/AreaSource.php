<?php

declare(strict_types=1);

namespace Finishing\Catalog\Seo;

use Finishing\Catalog\Models\Area;
use Finishing\Seo\Contracts\SeoSource;

/**
 * The areas the company has switched on.
 *
 * Governorates included: an active one has a page like any other area, and a
 * page that is indexed belongs in the sitemap.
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
            ->orderBy('sort');

        foreach ($query->cursor() as $area) {
            yield $area;
        }
    }
}
