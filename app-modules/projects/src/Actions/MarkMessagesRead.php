<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Models\Project;

/** Notes that one side has seen what the other wrote. */
final class MarkMessagesRead implements Action
{
    public function handle(Project $project, bool $byCustomer): void
    {
        $project->messages()->whereNull('read_at')
            ->whereNull($byCustomer ? 'customer_id' : 'user_id')
            ->update(['read_at' => now()]);
    }
}
