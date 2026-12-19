<?php

declare(strict_types=1);

namespace Finishing\Catalog\Seo;

use Finishing\Catalog\Models\Service;
use Finishing\Seo\Contracts\SeoSource;

/**
 * The catalog's published services, offered to the sitemap and to llms.txt.
 *
 * A generator, not an array: the sitemap must not hold the whole catalogue in
 * memory to write it out.
 */
final class ServiceSource implements SeoSource
{
    public function type(): string
    {
        return 'services';
    }

    public function records(): iterable
    {
        foreach (Service::query()->published()->orderBy('sort')->cursor() as $service) {
            yield $service;
        }
    }
}
