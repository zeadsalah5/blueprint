<?php

declare(strict_types=1);

namespace Finishing\Pricing\Events;

use Finishing\Core\Events\DomainEvent;

/** A price was set, changed or withdrawn, now or for a coming date. */
final class PriceChanged extends DomainEvent
{
    public function __construct(
        public readonly int $priceRuleId,
        public readonly int $serviceId,
        public readonly ?int $finishingLevelId,
        public readonly string $unit,
        public readonly ?int $oldMin,
        public readonly ?int $oldMax,
        public readonly ?int $newMin,
        public readonly ?int $newMax,
        public readonly string $effectiveFrom,
    ) {
        parent::__construct();
    }

    public function name(): string
    {
        return 'pricing.price_changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'price_rule_id' => $this->priceRuleId,
            'service_id' => $this->serviceId,
            'finishing_level_id' => $this->finishingLevelId,
            'unit' => $this->unit,
            'old' => ['min' => $this->oldMin, 'max' => $this->oldMax],
            'new' => ['min' => $this->newMin, 'max' => $this->newMax],
            'effective_from' => $this->effectiveFrom,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
