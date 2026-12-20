<?php

declare(strict_types=1);

namespace Finishing\Seo\Listeners;

use Finishing\Core\Events\ContentPublished;
use Finishing\Seo\Actions\RebuildInternalLinks;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Rebuilds the internal-link graph after anything is published.
 *
 * Queued, unlike the sitemap cache clear: this walks every registered source,
 * and an editor pressing publish should not wait for it. On this host the
 * queue is drained by cron each minute (ADR 20), so the graph is at most a
 * minute behind — and nothing a visitor sees depends on it, only the admin's
 * link count.
 *
 * It lives here rather than in catalog from phase 05, because the graph now
 * spans projects and articles too and no single content module can own it.
 */
final class RefreshInternalLinks implements ShouldQueue
{
    public function __construct(
        private readonly RebuildInternalLinks $links,
    ) {}

    public function handle(ContentPublished $event): void
    {
        $this->links->handle();
    }
}
