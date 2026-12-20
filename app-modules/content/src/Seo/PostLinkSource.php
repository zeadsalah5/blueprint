<?php

declare(strict_types=1);

namespace Finishing\Content\Seo;

use Finishing\Catalog\Models\Service;
use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Seo\Contracts\LinkSource;
use Finishing\Seo\Data\LinkPair;

/**
 * An article links to the services it is about and to its category, and is
 * linked back from both.
 *
 * The service link is what puts "اقرأ أيضًا" on a service page, and it is
 * also what the SEO checklist counts when it asks whether a service page has
 * enough internal links.
 */
final class PostLinkSource implements LinkSource
{
    public const string SERVICE_TO_POST = 'service-post';

    public const string POST_TO_SERVICE = 'post-service';

    public const string CATEGORY_TO_POST = 'category-post';

    public const string POST_TO_CATEGORY = 'post-category';

    public function pairs(): iterable
    {
        foreach (Post::query()->published()->with('services:id')->cursor() as $post) {
            $id = (int) $post->getKey();

            yield new LinkPair(PostCategory::class, $post->post_category_id, Post::class, $id, self::CATEGORY_TO_POST);
            yield new LinkPair(Post::class, $id, PostCategory::class, $post->post_category_id, self::POST_TO_CATEGORY);

            foreach ($post->services as $service) {
                yield new LinkPair(Service::class, (int) $service->id, Post::class, $id, self::SERVICE_TO_POST);
                yield new LinkPair(Post::class, $id, Service::class, (int) $service->id, self::POST_TO_SERVICE);
            }
        }
    }
}
