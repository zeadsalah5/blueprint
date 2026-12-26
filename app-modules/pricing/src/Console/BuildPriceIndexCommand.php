<?php

declare(strict_types=1);

namespace Finishing\Pricing\Console;

use Carbon\CarbonImmutable;
use Finishing\Pricing\Actions\BuildPriceIndex;
use Finishing\Pricing\Models\PriceIndexSnapshot;
use Illuminate\Console\Command;

/** Asked every night and works once a month, so a month the server slept through its first day is not lost. */
final class BuildPriceIndexCommand extends Command
{
    protected $signature = 'pricing:build-index {month? : 2027-01, to work a month out again}';

    protected $description = 'Work out last month\'s price index from accepted quotations';

    public function handle(BuildPriceIndex $build): int
    {
        $asked = $this->argument('month');

        if (is_string($asked) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $asked) !== 1) {
            $this->error('Write the month as 2027-01.');

            return self::FAILURE;
        }

        $month = is_string($asked) ? CarbonImmutable::parse($asked.'-01') : CarbonImmutable::now('Africa/Cairo')->startOfMonth()->subMonth();

        if ($month->endOfMonth()->isFuture()) {
            $this->error('That month is not over.');

            return self::FAILURE;
        }

        if (! is_string($asked) && PriceIndexSnapshot::query()->where('month', $month->toDateString())->exists()) {
            return self::SUCCESS;
        }

        $this->info("{$month->format('Y-m')}: {$build->handle($month)} averages.");

        return self::SUCCESS;
    }
}
