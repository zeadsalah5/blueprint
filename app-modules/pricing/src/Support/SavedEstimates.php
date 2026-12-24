<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Crm\Contracts\LeadEstimates;
use Finishing\Crm\Data\LeadEstimateData;
use Finishing\Pricing\Actions\RenderEstimatePdf;
use Finishing\Pricing\Data\EstimateLine;
use Finishing\Pricing\Data\EstimateResult;
use Finishing\Pricing\Models\Estimate;

/** Answers the lead screen. In Arabic, whatever language the visitor used: the panel is Arabic. */
final class SavedEstimates implements LeadEstimates
{
    public function __construct(private readonly RenderEstimatePdf $pdf) {}

    public function forLead(int $leadId): ?LeadEstimateData
    {
        $estimate = $this->find($leadId);

        if ($estimate === null) {
            return null;
        }

        return new LeadEstimateData(
            total: PriceText::range($estimate->total_min, $estimate->total_max, 'ar'),
            unit: $estimate->property_type->label().' '.$estimate->size_sqm.' م² · '.$estimate->rooms.' غرف · '
                .$estimate->bathrooms.' حمام · '.EstimateResult::text($estimate->level_name, 'ar'),
            lines: array_map(
                static fn (EstimateLine $line): string => EstimateResult::text($line->name, 'ar')
                    .' ('.$line->quantity().' '.$line->unit->abbreviation().'): '
                    .PriceText::range($line->totalMin, $line->totalMax, 'ar'),
                $estimate->result()->lines,
            ),
            fileName: RenderEstimatePdf::fileName($estimate),
        );
    }

    public function pdf(int $leadId): ?string
    {
        $estimate = $this->find($leadId);

        return $estimate === null ? null : $this->pdf->handle($estimate);
    }

    private function find(int $leadId): ?Estimate
    {
        return Estimate::query()->with('items')->where('lead_id', $leadId)->latest('id')->first();
    }
}
