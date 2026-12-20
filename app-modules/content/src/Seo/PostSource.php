<?php

declare(strict_types=1);

namespace Finishing\Content\Seo;

use Finishing\Content\Models\Post;
use Finishing\Seo\Contracts\SeoSource;

/**
 * The published articles, for `sitemap-posts.xml` and `llms.txt`.
 */
final class PostSource implements SeoSource
{
    public function type(): string
    {
        return 'posts';
    }

    public function records(): iterable
    {
        foreach (Post::query()->published()->latest('published_at')->cursor() as $post) {
            yield $post;
        }
    }
}
