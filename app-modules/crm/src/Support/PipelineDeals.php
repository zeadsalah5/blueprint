<?php

declare(strict_types=1);

namespace Finishing\Crm\Support;

use Finishing\Crm\Actions\ChangeLeadStatus;
use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Crm\Data\LeadDealData;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Illuminate\Database\Query\Builder;

final class PipelineDeals implements LeadDeals
{
    public function __construct(private readonly ChangeLeadStatus $status) {}

    public function find(int $leadId): ?LeadDealData
    {
        $lead = Lead::query()->find($leadId);

        return $lead === null ? null : new LeadDealData(
            id: $lead->id,
            reference: $lead->reference,
            name: $lead->name,
            phone: $lead->phone,
            email: $lead->email,
            locale: $lead->locale ?? 'ar',
            areaId: $lead->area_id,
            assignedTo: $lead->assigned_to,
            canBeQuoted: in_array($lead->status, [LeadStatus::VisitBooked, LeadStatus::Quoted], true),
            sizeSqm: $lead->size_sqm,
            finishingLevelId: $lead->finishing_level_id,
        );
    }

    public function assignedTo(int $userId): Builder
    {
        return Lead::query()->select('id')->where('assigned_to', $userId)->toBase();
    }

    /** A new offer reopens a lost lead, but never a won one. */
    public function markQuoted(int $leadId): void
    {
        $lead = Lead::query()->findOrFail($leadId);

        if ($lead->status !== LeadStatus::Won) {
            $this->status->handle($lead, LeadStatus::Quoted);
        }
    }

    public function markWon(int $leadId): void
    {
        $this->status->handle(Lead::query()->findOrFail($leadId), LeadStatus::Won);
    }
}
