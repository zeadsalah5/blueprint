<?php

declare(strict_types=1);

namespace App\Listeners;

use Finishing\Core\Actions\RunBackup;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * What /up answers for, so one outside uptime check covers all of it.
 *
 * The cron matters as much as the page: with it stopped the site looks fine
 * while no mail, reminder or backup goes out.
 */
class CheckHealth
{
    /** Written by the scheduler every minute. */
    public const string HEARTBEAT = 'scheduler.heartbeat';

    public function handle(DiagnosingHealth $event): void
    {
        DB::connection()->getPdo();

        if (! config('monitoring.check_jobs')) {
            return;
        }

        $this->recent(self::HEARTBEAT, minutes: 15, name: 'The scheduler');
        $this->recent(RunBackup::LAST_RUN, minutes: 26 * 60, name: 'The backup');
    }

    private function recent(string $key, int $minutes, string $name): void
    {
        $last = (int) Cache::get($key, 0);

        if ($last < now()->subMinutes($minutes)->getTimestamp()) {
            throw new RuntimeException("{$name} has not run in time.");
        }
    }
}
