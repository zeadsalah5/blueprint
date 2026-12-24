<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Finishing\Pricing\Enums\AuditLocation;
use Finishing\Pricing\Enums\AuditTier;
use Finishing\Pricing\Enums\UnitState;
use Spatie\LaravelData\Data;

/** What the visitor told the cost auditor. */
class QuoteAuditInput extends Data
{
    public function __construct(
        public int $area,
        public UnitState $unitState,
        public AuditTier $tier,
        public int $bathrooms,
        public int $rooms,
        public int $acUnits,
        public bool $hasElevator,
        public bool $needsAluminum,
        public ?AuditLocation $location = null,
        /** Piasters. */
        public ?int $competitorQuote = null,
    ) {}
}
