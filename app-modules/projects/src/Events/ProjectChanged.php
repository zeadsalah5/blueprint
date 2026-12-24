<?php

declare(strict_types=1);

namespace Finishing\Projects\Events;

use Finishing\Core\Events\DomainEvent;

/** Something about a project changed. Dispatched inside the transaction that changed it. */
final class ProjectChanged extends DomainEvent
{
    /**
     * @param  array<string, mixed>  $details
     * @param  bool  $isPublic  Whether the customer may know. Problems and materials stay inside.
     */
    public function __construct(
        public readonly int $projectId,
        public readonly string $projectUlid,
        public readonly string $change,
        public readonly array $details = [],
        public readonly bool $isPublic = true,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return $this->change;
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['project' => $this->projectUlid] + $this->details;
    }
}
