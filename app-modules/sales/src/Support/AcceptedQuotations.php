<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Carbon\CarbonImmutable;
use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Pricing\Contracts\AcceptedOffers;
use Finishing\Pricing\Data\AcceptedOffer;
use Finishing\Sales\Data\QuotedUnit;
use Finishing\Sales\Enums\ResponseKind;
use Finishing\Sales\Models\Quotation;

final class AcceptedQuotations implements AcceptedOffers
{
    public function __construct(private readonly LeadDeals $leads) {}

    public function between(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $found = [];

        foreach (Quotation::query()->with('versions.response')->whereHas('versions.response', static fn ($response) => $response
            ->where('kind', ResponseKind::Accepted)->where('created_at', '>=', $from)->where('created_at', '<', $until))->lazyById(100) as $quotation) {
            // Only what the customer has now. An offer replaced by a newer one is no longer a price anybody agreed to.
            $version = $quotation->sentVersion();
            $answer = $version?->response;

            if ($version === null || $answer?->created_at === null || $answer->kind !== ResponseKind::Accepted
                || $answer->created_at < $from || $answer->created_at >= $until
                || ! $version->is_whole_unit || $version->finishing_level_id === null || $answer->subtotal <= 0
                || $version->size_sqm === null || $version->size_sqm < QuotedUnit::SMALLEST) {
                continue;
            }

            $last = $found[$quotation->customer_phone] ?? null;

            if ($last === null || $answer->created_at >= $last[0]) {
                $found[$quotation->customer_phone] = [$answer->created_at, new AcceptedOffer(
                    levelId: $version->finishing_level_id,
                    areaId: $this->leads->find($quotation->lead_id)?->areaId,
                    perSqm: (int) round($answer->subtotal / $version->size_sqm),
                )];
            }
        }

        return array_column(array_values($found), 1);
    }
}
