<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Notifications\Models\CustomerNotification;
use Finishing\Notifications\Models\MessageLog;
use Illuminate\Notifications\DatabaseNotification;

/** Old messages hold addresses and links that nobody needs any more. */
final class PruneNotifications implements Action
{
    public const int DAYS = 180;

    public function handle(): int
    {
        $before = now()->subDays(self::DAYS);

        return MessageLog::query()->where('created_at', '<', $before)->delete()
            + CustomerNotification::query()->where('created_at', '<', $before)->delete()
            + DatabaseNotification::query()->where('created_at', '<', $before)->delete();
    }
}
