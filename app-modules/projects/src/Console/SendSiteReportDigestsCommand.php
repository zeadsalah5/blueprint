<?php

declare(strict_types=1);

namespace Finishing\Projects\Console;

use Finishing\Projects\Actions\SendSiteReportDigests;
use Illuminate\Console\Command;

final class SendSiteReportDigestsCommand extends Command
{
    protected $signature = 'projects:send-report-digests';

    protected $description = 'Tell customers that their site reported today';

    public function handle(SendSiteReportDigests $digests): int
    {
        $this->info("Told {$digests->handle()}.");

        return self::SUCCESS;
    }
}
