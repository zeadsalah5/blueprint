<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Core\Actions\Action;
use Finishing\Crm\Actions\SubmitLead;
use Finishing\Crm\Data\LeadAttribution;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Pricing\Data\EstimateContact;
use Finishing\Pricing\Data\EstimateInput;
use Finishing\Pricing\Events\EstimateSaved;
use Finishing\Pricing\Models\Estimate;
use Finishing\Pricing\Support\EstimatePaper;
use Finishing\Pricing\Support\PriceText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;

/**
 * Turns a calculator result into a lead with a saved estimate.
 *
 * The figures are worked out again here. Whatever the browser last showed,
 * only today's price list decides what is saved and sent.
 *
 * The lead commits first and on its own. `SubmitLead` announces it after its
 * commit, and wrapping both in one transaction would announce a lead that a
 * failure below could still undo.
 */
final class RequestEstimate implements Action
{
    public function __construct(
        private readonly CalculateEstimate $calculate,
        private readonly SubmitLead $submit,
        private readonly CustomerMessages $messages,
    ) {}

    public function handle(
        EstimateInput $input,
        EstimateContact $contact,
        string $locale,
        ?LeadAttribution $attribution = null,
        ?string $consentIp = null,
    ): Estimate {
        $result = $this->calculate->handle($input);

        if ($result === null) {
            throw new InvalidArgumentException('This estimate can no longer be priced.');
        }

        $level = FinishingLevel::query()->findOrFail($input->finishingLevelId);

        $lead = $this->submit->handle(
            submission: new LeadSubmission(
                name: $contact->name,
                phone: $contact->phone,
                source: LeadSource::Calculator,
                email: $contact->email,
                areaId: $contact->areaId,
                propertyType: $input->propertyType,
                sizeSqm: $input->sqm,
                finishingLevelId: $level->id,
                consented: true,
            ),
            attribution: $attribution,
            consentIp: $consentIp,
        );

        $estimate = DB::transaction(static function () use ($input, $result, $level, $lead, $locale): Estimate {
            $estimate = Estimate::query()->create([
                'lead_id' => $lead->id,
                'lead_reference' => $lead->reference,
                'property_type' => $input->propertyType,
                'size_sqm' => $input->sqm,
                'rooms' => $input->rooms,
                'bathrooms' => $input->bathrooms,
                'finishing_level_id' => $level->id,
                'level_name' => $level->getTranslations('name'),
                'total_min' => $result->totalMin,
                'total_max' => $result->totalMax,
                'locale' => $locale,
            ]);

            foreach (array_values($result->lines) as $sort => $line) {
                $estimate->items()->create([
                    'service_id' => $line->serviceId,
                    'name' => $line->name,
                    'section' => $line->section,
                    'unit' => $line->unit,
                    'quantity_milli' => $line->quantityMilli,
                    'unit_min' => $line->unitMin,
                    'unit_max' => $line->unitMax,
                    'total_min' => $line->totalMin,
                    'total_max' => $line->totalMax,
                    'is_optional' => $line->isOptional,
                    'sort' => $sort,
                ]);
            }

            return $estimate;
        });

        $event = new EstimateSaved($estimate->id, $estimate->ulid, $lead->id, $estimate->total_min, $estimate->total_max);
        Event::dispatch($event);

        if ($lead->email !== null) {
            $this->messages->send(new OutgoingMessage(MessageKind::EstimateReady, $lead->email, [
                'name' => $lead->name,
                'range' => PriceText::range($estimate->total_min, $estimate->total_max, $locale),
                'reference' => $estimate->lead_reference,
            ], customerId: $lead->customer_id, locale: $locale, paper: EstimatePaper::class, paperId: $estimate->id));
        }

        return $estimate;
    }
}
