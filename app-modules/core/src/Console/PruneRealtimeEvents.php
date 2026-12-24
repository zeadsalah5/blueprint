<?php

declare(strict_types=1);

namespace Finishing\Core\Console;

use Finishing\Core\Realtime\PollingRealtimeChannel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Updates only matter to a page that is open. The records behind them stay. */
final class PruneRealtimeEvents extends Command
{
    protected $signature = 'realtime:prune';

    protected $description = 'Delete live updates older than two days';

    public function handle(): int
    {
        $deleted = DB::table(PollingRealtimeChannel::TABLE)->where('created_at', '<', now()->subDays(2))->delete();
        $this->info("Deleted {$deleted}.");

        return self::SUCCESS;
    }
}
