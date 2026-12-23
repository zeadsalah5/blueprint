<?php

declare(strict_types=1);

namespace Finishing\Crm\Actions;

use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Events\SiteVisitReleased;
use Finishing\Crm\Models\EngineerSlot;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cancels a booked visit and hands the slot back.
 *
 * The slot is reused rather than discarded: the engineer is still free then,
 * and a cancelled visit that leaves a hole in the calendar costs the company
 * the appointment someone else could have taken.
 *
 * The lead drops back to Qualified, not to New. It has been spoken to and
 * qualified — sending it back to the top of the pipeline would lose that and
 * put it in front of an agent as untouched work.
 */
final readonly class ReleaseSiteVisit
{
    public function __construct(private ChangeLeadStatus $status) {}

    public function handle(EngineerSlot $slot): EngineerSlot
    {
        $lead = $slot->lead;

        if ($lead === null) {
            throw new RuntimeException('That slot is not booked.');
        }

        DB::transaction(function () use ($slot, $lead): void {
            $slot->forceFill([
                'lead_id' => null,
                'booked_at' => null,
                'confirmed_at' => null,
                'reminded_at' => null,
            ])->save();

            if ($lead->status === LeadStatus::VisitBooked) {
                $this->status->handle($lead, LeadStatus::Qualified);
            }

            activity()
                ->performedOn($lead)
                ->withProperties(['slot' => $slot->ulid])
                ->log('site visit cancelled');
        });

        SiteVisitReleased::dispatch($lead, $slot);

        return $slot;
    }
}
