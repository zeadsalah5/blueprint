<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Console;

use Finishing\Aftercare\Actions\SendReviewRequests;
use Illuminate\Console\Command;

final class SendReviewRequestsCommand extends Command
{
    protected $signature = 'aftercare:send-review-requests';

    protected $description = 'Ask customers for a Google review, once a project, after the handover';

    public function handle(SendReviewRequests $requests): int
    {
        $this->info("Asked {$requests->handle()}.");

        return self::SUCCESS;
    }
}
