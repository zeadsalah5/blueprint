<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Pricing\Actions\CalculateEstimate;
use Finishing\Pricing\Data\EstimateInput;
use Finishing\Pricing\Data\EstimateResult;
use Finishing\Pricing\Enums\AuditTier;
use Finishing\Pricing\Enums\UnitState;
use Finishing\Pricing\Models\QuoteAudit;

/**
 * What the calculator says about the same flat.
 *
 * The two public tools have separate price lists, so this is how staff notice
 * that they have drifted apart. The calculator does not ask what condition a
 * flat is in and has no ultra level, so only bare-brick flats at the two
 * shared levels compare.
 */
final class CalculatorComparison
{
    public function __construct(private readonly CalculateEstimate $calculate) {}

    public function for(QuoteAudit $audit): ?EstimateResult
    {
        $key = match ($audit->tier) {
            AuditTier::Lux => QualityTier::Economy,
            AuditTier::SuperLux => QualityTier::SuperLux,
            AuditTier::UltraLux => null,
        };

        if ($key === null || $audit->unit_state !== UnitState::RedBrick) {
            return null;
        }

        $level = FinishingLevel::query()->active()->where('key', $key)->first();

        return $level === null ? null : $this->calculate->handle(new EstimateInput(
            propertyType: PropertyType::Apartment,
            sqm: $audit->area,
            rooms: $audit->rooms,
            bathrooms: $audit->bathrooms,
            finishingLevelId: $level->id,
        ));
    }
}
