<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Pricing\Data\QuoteRiskResult;
use Finishing\Pricing\Enums\QuoteRisk;
use Finishing\Pricing\Support\AuditorRates;

/** Places another company's quote against our cost-plus total. Both limits count as fair. */
final class DetectQuoteRisk implements Action
{
    public function handle(?int $quote, int $costPlus, AuditorRates $rates): ?QuoteRiskResult
    {
        if ($quote === null || $quote <= 0 || $costPlus <= 0) {
            return null;
        }

        // Compared as products, so a quote sitting exactly on a limit is never
        // pushed over it by a division.
        $level = match (true) {
            $quote * 10_000 < $costPlus * $rates->get('high_risk_ratio') => QuoteRisk::HighRisk,
            $quote * 10_000 > $costPlus * $rates->get('overpriced_ratio') => QuoteRisk::Overpriced,
            default => QuoteRisk::FairRange,
        };

        return new QuoteRiskResult(
            level: $level,
            percent: $level === QuoteRisk::FairRange ? 0 : (int) round(abs($costPlus - $quote) * 100 / $costPlus),
        );
    }
}
