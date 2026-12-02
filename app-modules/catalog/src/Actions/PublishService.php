<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Events\ContentPublished;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Makes a service visible on the public site.
 *
 * `published_at` is set only the first time, so re-publishing after an archive
 * keeps the original date — the one schema.org `datePublished` and the sitemap
 * both read.
 *
 * The event is dispatched after the transaction commits, not inside it. The
 * seo module rebuilds sitemaps from this event and the queue is drained by
 * cron (ADR 20); a listener that ran before the commit could read a row that
 * is not there yet.
 */
final class PublishService implements Action
{
    public function handle(Service $service): Service
    {
        $event = DB::transaction(static function () use ($service): ContentPublished {
            $service->status = PublishStatus::Published;
            $service->published_at ??= now();
            $service->save();

            $event = ContentPublished::from($service, 'service');

            activity()
                ->performedOn($service)
                ->event($event->name())
                ->withProperties($event->payload())
                ->log('نشر خدمة');

            return $event;
        });

        Event::dispatch($event);

        return $service;
    }
}
