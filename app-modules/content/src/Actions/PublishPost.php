<?php

declare(strict_types=1);

namespace Finishing\Content\Actions;

use Finishing\Content\Models\Post;
use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Events\ContentPublished;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Makes an article visible.
 *
 * `published_at` is set only the first time, so re-publishing after an
 * archive keeps the original date — the one `datePublished` and the sitemap
 * both read, and the one the byline shows.
 *
 * The event is dispatched after the transaction commits, for the reason
 * PublishService gives: the sitemap and search listeners read rows that must
 * already be there.
 */
final class PublishPost implements Action
{
    public function handle(Post $post): Post
    {
        $event = DB::transaction(static function () use ($post): ContentPublished {
            $post->status = PublishStatus::Published;
            $post->published_at ??= now();
            $post->save();

            $event = ContentPublished::from($post, 'post');

            activity()
                ->performedOn($post)
                ->event($event->name())
                ->withProperties($event->payload())
                ->log('نشر مقال');

            return $event;
        });

        Event::dispatch($event);

        return $post;
    }
}
