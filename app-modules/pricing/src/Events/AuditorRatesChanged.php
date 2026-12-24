<?php

declare(strict_types=1);

namespace Finishing\Pricing\Events;

use Finishing\Core\Events\DomainEvent;

/** One or more of the cost auditor's rates changed. */
final class AuditorRatesChanged extends DomainEvent
{
    public function __construct(
        /** @var array<string, int> */
        public readonly array $old,
        /** @var array<string, int> */
        public readonly array $new,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'pricing.auditor_rates_changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'old' => $this->old,
            'new' => $this->new,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
