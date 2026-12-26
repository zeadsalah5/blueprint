<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Enums\QuotationStatus;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Models\Quotation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Opens an empty quotation for a lead whose visit is booked. */
final class CreateQuotation implements Action
{
    public function __construct(private readonly LeadDeals $leads) {}

    public function handle(int $leadId, ?int $userId = null): Quotation
    {
        $lead = $this->leads->find($leadId);

        if ($lead === null || ! $lead->canBeQuoted) {
            throw new QuotationRefused(QuotationProblem::NotVisited);
        }

        return DB::transaction(static function () use ($lead, $userId): Quotation {
            $quotation = Quotation::query()->create([
                // Replaced below: the number comes from the row itself, so two
                // people creating at once can never be given the same one.
                'reference' => Str::random(20),
                'lead_id' => $lead->id,
                'lead_reference' => $lead->reference,
                'status' => QuotationStatus::Draft,
                'customer_name' => $lead->name,
                'customer_phone' => $lead->phone,
                'customer_email' => $lead->email,
                'locale' => $lead->locale,
                'created_by' => $userId,
            ]);

            $quotation->update(['reference' => sprintf('Q-%s-%05d', now('Africa/Cairo')->format('y'), $quotation->id)]);
            $quotation->versions()->create(['number' => 1, 'size_sqm' => $lead->sizeSqm, 'finishing_level_id' => $lead->finishingLevelId]);

            activity()->performedOn($quotation)->event('quotation.created')
                ->withProperties(['reference' => $quotation->reference, 'lead' => $lead->reference])
                ->log('إنشاء عرض سعر');

            return $quotation;
        });
    }
}
