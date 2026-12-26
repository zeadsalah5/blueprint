<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Events;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Core\Events\DomainEvent;

/** Dispatched inside the transaction, so a listener that sends anything must wait for the commit. */
final class AftercareChanged extends DomainEvent
{
    /**
     * @param  int  $subjectId  A warranty for the news about warranties, otherwise a maintenance request.
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly AftercareNews $news,
        public readonly int $projectId,
        public readonly int $subjectId,
        public readonly array $details = [],
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return $this->news->value;
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->details;
    }
}
