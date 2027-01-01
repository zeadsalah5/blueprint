<?php

declare(strict_types=1);

namespace Finishing\Content\Actions;

use Finishing\Content\Models\Post;
use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;

/**
 * Saves what the article form holds.
 *
 * Choosing «منشور» goes through `PublishPost`, so the status select and the
 * publish button both stamp the date and refresh the sitemap and the search.
 * A published article whose date was cleared goes the same way: without a date
 * it would read «منشور» here and be a 404 on the site.
 */
final class SavePost implements Action
{
    public function __construct(private readonly PublishPost $publish) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Post $post, array $data): Post
    {
        $wasPublished = $post->exists && $post->status === PublishStatus::Published;

        $post->fill($data);

        if ($post->status === PublishStatus::Published && (! $wasPublished || $post->published_at === null)) {
            return $this->publish->handle($post);
        }

        $post->save();

        return $post;
    }
}
