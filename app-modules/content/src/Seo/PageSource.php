<?php

declare(strict_types=1);

namespace Finishing\Content\Seo;

use Finishing\Content\Models\Page;
use Finishing\Seo\Contracts\SeoSource;

/** About, privacy and terms, once published. */
final class PageSource implements SeoSource
{
    public function type(): string
    {
        return 'company';
    }

    public function records(): iterable
    {
        foreach (Page::query()->published()->orderBy('id')->cursor() as $page) {
            yield $page;
        }
    }
}
