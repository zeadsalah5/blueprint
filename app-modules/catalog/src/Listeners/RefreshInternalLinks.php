<?php

declare(strict_types=1);

namespace Finishing\Catalog\Listeners;

use Finishing\Catalog\Actions\GenerateInternalLinks;
use Finishing\Core\Events\ContentPublished;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Rebuilds the internal-link graph after anything is published.
 *
 * Queued, unlike the sitemap cache clear: this walks the whole catalogue,
 * and an editor pressing publish should not wait for it. On this host the
 * queue is drained by cron each minute (ADR 20), so the graph is at most a
 * minute behind — and nothing a visitor sees depends on it, only the admin's
 * link count.
 */
final class RefreshInternalLinks implements ShouldQueue
{
    public function __construct(
        private readonly GenerateInternalLinks $links,
    ) {}

    public function handle(ContentPublished $event): void
    {
        $this->links->handle();
    }
}
