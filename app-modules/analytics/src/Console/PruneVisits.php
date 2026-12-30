<?php

declare(strict_types=1);

namespace Finishing\Analytics\Console;

use Finishing\Analytics\Models\ContactClick;
use Finishing\Analytics\Models\Visit;
use Finishing\Analytics\Support\VisitLog;
use Illuminate\Console\Command;

/** Forgets visits after 90 days. An address is personal data, and the table grows with every bot. */
final class PruneVisits extends Command
{
    protected $signature = 'analytics:prune-visits';

    protected $description = 'Delete visits and contact clicks older than 90 days';

    public function handle(): int
    {
        $before = now()->subDays(VisitLog::KEEP_DAYS);
        $deleted = 0;

        foreach ([Visit::class, ContactClick::class] as $model) {
            $deleted += $model::query()->where('created_at', '<', $before)->toBase()->delete();
        }

        $this->info("Deleted {$deleted}.");

        return self::SUCCESS;
    }
}
