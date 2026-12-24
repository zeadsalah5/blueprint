<?php

declare(strict_types=1);

namespace Finishing\Seo\Console;

use Finishing\Seo\Models\NotFoundHit;
use Illuminate\Console\Command;

/** Forgets dead links nobody has asked for in 90 days, so a crawler cannot fill the table. */
final class PruneNotFoundHits extends Command
{
    protected $signature = 'seo:prune-not-found';

    protected $description = 'Delete 404 records with no hit in 90 days';

    public function handle(): int
    {
        $deleted = NotFoundHit::query()->where('last_hit_at', '<', now()->subDays(90))->delete();
        $this->info("Deleted {$deleted}.");

        return self::SUCCESS;
    }
}
