<?php

declare(strict_types=1);

namespace Finishing\Content\Actions;

use Finishing\Content\Models\Page;
use Finishing\Content\Support\ArticleBody;
use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Events\ContentPublished;
use Finishing\Core\Support\Locales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;

/**
 * Makes a fixed page visible.
 *
 * Refused while it is empty in Arabic, or while any `[…]` is left in it. The
 * legal drafts mark every decision only the company can make that way, and a
 * published policy with a gap in it is worse than none.
 */
final class PublishPage implements Action
{
    public function handle(Page $page): Page
    {
        if (! $page->speaks(Locales::DEFAULT)) {
            throw new InvalidArgumentException('empty');
        }

        foreach (Locales::SUPPORTED as $locale) {
            if (preg_match('/\[[^\]]+\]/u', ArticleBody::plainText($page->body ?? [], $locale)) === 1) {
                throw new InvalidArgumentException('unfinished');
            }
        }

        $event = DB::transaction(static function () use ($page): ContentPublished {
            $page->status = PublishStatus::Published;
            $page->published_at ??= now();
            $page->save();

            $event = ContentPublished::from($page, 'page');

            activity()->performedOn($page)->event($event->name())->withProperties($event->payload())->log('نشر صفحة');

            return $event;
        });

        Event::dispatch($event);

        return $page;
    }
}
