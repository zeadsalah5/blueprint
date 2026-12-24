<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Core\Contracts\RealtimeChannel;
use Finishing\Projects\Events\ProjectChanged;

/** Tells the open pages. The channel itself waits for the commit. */
final class PushProjectUpdate
{
    public function __construct(private readonly RealtimeChannel $live) {}

    public function handle(ProjectChanged $event): void
    {
        if ($event->isPublic) {
            $this->live->publish('project.'.$event->projectUlid, $event->change);
        }
    }
}
