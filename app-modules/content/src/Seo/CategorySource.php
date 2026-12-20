<?php

declare(strict_types=1);

namespace Finishing\Content\Seo;

use Finishing\Content\Models\PostCategory;
use Finishing\Seo\Contracts\SeoSource;

/**
 * The blog's category pages.
 *
 * `isSeoIndexable()` on the model excludes a category with nothing published
 * in it, so an empty heading never reaches the sitemap.
 */
final class CategorySource implements SeoSource
{
    public function type(): string
    {
        return 'blog-categories';
    }

    public function records(): iterable
    {
        foreach (PostCategory::query()->where('is_active', true)->orderBy('sort')->cursor() as $category) {
            yield $category;
        }
    }
}
