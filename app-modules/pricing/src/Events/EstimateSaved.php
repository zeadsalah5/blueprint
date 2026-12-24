<?php

declare(strict_types=1);

namespace Finishing\Pricing\Events;

use Finishing\Core\Events\DomainEvent;

/** A visitor asked for the breakdown, and it is on their lead. */
final class EstimateSaved extends DomainEvent
{
    public function __construct(
        public readonly int $estimateId,
        public readonly string $ulid,
        public readonly int $leadId,
        public readonly int $totalMin,
        public readonly int $totalMax,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'pricing.estimate_saved';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'estimate_id' => $this->estimateId,
            'ulid' => $this->ulid,
            'lead_id' => $this->leadId,
            'total' => ['min' => $this->totalMin, 'max' => $this->totalMax],
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
