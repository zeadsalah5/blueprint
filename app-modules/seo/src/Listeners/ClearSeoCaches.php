<?php

declare(strict_types=1);

namespace Finishing\Seo\Listeners;

use Finishing\Core\Events\ContentPublished;
use Finishing\Seo\Http\Controllers\SeoFilesController;
use Finishing\Seo\Support\SeoSources;
use Illuminate\Support\Facades\Cache;

/**
 * Drops the cached sitemaps and llms.txt when anything is published.
 *
 * Synchronous on purpose, despite the queue being right there. Clearing a
 * handful of cache keys costs less than enqueueing the job would, and on
 * this host the queue is drained by cron once a minute (ADR 20) — so a
 * queued clear would leave a crawler up to a minute behind an editor for no
 * gain.
 */
final class ClearSeoCaches
{
    public function __construct(
        private readonly SeoSources $sources,
    ) {}

    public function handle(ContentPublished $event): void
    {
        $this->flush();
    }

    public function flush(): void
    {
        $keys = [
            SeoFilesController::CACHE_TAG.':index',
            SeoFilesController::CACHE_TAG.':llms',
            SeoFilesController::CACHE_TAG.':robots',
            SeoFilesController::CACHE_TAG.':pages',
        ];

        foreach ($this->sources->types() as $type) {
            $keys[] = SeoFilesController::CACHE_TAG.':'.$type;
        }

        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }
}
