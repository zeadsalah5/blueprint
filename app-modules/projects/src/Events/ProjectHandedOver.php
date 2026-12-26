<?php

declare(strict_types=1);

namespace Finishing\Projects\Events;

use Finishing\Core\Events\DomainEvent;

/** The customer has their home. Dispatched inside the transaction, and again if a reopened project is handed over again. */
final class ProjectHandedOver extends DomainEvent
{
    public function __construct(public readonly int $projectId, public readonly string $projectUlid)
    {
        parent::__construct();
    }

    public function name(): string
    {
        return 'project.handed_over';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['project' => $this->projectUlid];
    }
}
