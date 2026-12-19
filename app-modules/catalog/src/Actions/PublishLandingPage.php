<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Exceptions\LandingPageNotReady;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Events\ContentPublished;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Makes a service x area page visible — if it has earned it.
 *
 * The gate is the whole point of this Action. A landing page is the one kind
 * of page on this platform that can be mass-produced, and a hundred
 * near-identical ones is a doorway-page penalty rather than a hundred
 * rankings. So publishing runs every check and refuses on any failure,
 * rather than warning and proceeding.
 *
 * Nothing can pass today: the local-project check needs the portfolio module,
 * which arrives in phase 05. That is deliberate (see `HasLocalProject`).
 *
 * `published_at` is set only the first time, like `PublishService`, so
 * re-publishing after an archive keeps the original date that schema.org and
 * the sitemap both read. The event is dispatched after the commit, because
 * the sitemap listener must not read a row that is not there yet.
 */
final class PublishLandingPage implements Action
{
    public function __construct(
        private readonly AssessLandingPage $assess,
    ) {}

    /**
     * @throws LandingPageNotReady
     */
    public function handle(LandingPage $page): LandingPage
    {
        $results = $this->assess->handle($page);

        if (! AssessLandingPage::allPassed($results)) {
            throw LandingPageNotReady::from($results);
        }

        $event = DB::transaction(static function () use ($page): ContentPublished {
            $page->status = PublishStatus::Published;
            $page->published_at ??= now();
            $page->save();

            $event = ContentPublished::from($page, 'landing');

            activity()
                ->performedOn($page)
                ->event($event->name())
                ->withProperties($event->payload())
                ->log('نشر صفحة خدمة × منطقة');

            return $event;
        });

        Event::dispatch($event);

        return $page;
    }
}
