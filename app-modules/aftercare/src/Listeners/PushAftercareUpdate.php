<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Listeners;

use Finishing\Aftercare\Events\AftercareChanged;
use Finishing\Core\Contracts\RealtimeChannel;
use Finishing\Projects\Contracts\ProjectDirectory;

/** Tells the customer's open page, on the project's own channel. The channel itself waits for the commit. */
final class PushAftercareUpdate
{
    public function __construct(private readonly RealtimeChannel $live, private readonly ProjectDirectory $projects) {}

    public function handle(AftercareChanged $event): void
    {
        $project = $event->news->isPublic() ? $this->projects->find($event->projectId) : null;

        if ($project !== null) {
            $this->live->publish('project.'.$project->ulid, $event->news->value);
        }
    }
}
