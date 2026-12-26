<?php

declare(strict_types=1);

namespace Finishing\Crm\Actions;

use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Events\SiteVisitBooked;
use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Support\VisitMessage;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Enums\MessageKind;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Books one engineer slot for one lead.
 *
 * The slot row is claimed with a conditional update rather than a read then a
 * write, because two coordinators opening the same slot is the ordinary case,
 * not the rare one: `where lead_id is null` makes the database the arbiter, so
 * the second one gets a refusal instead of silently overwriting the first.
 */
final readonly class BookSiteVisit
{
    public function __construct(
        private ChangeLeadStatus $status,
        private CustomerMessages $messages,
    ) {}

    public function handle(Lead $lead, EngineerSlot $slot): EngineerSlot
    {
        if ($slot->starts_at->isPast()) {
            throw new RuntimeException('That slot has already passed.');
        }

        $booked = DB::transaction(function () use ($lead, $slot): EngineerSlot {
            $claimed = EngineerSlot::query()
                ->whereKey($slot->getKey())
                ->whereNull('lead_id')
                ->update([
                    'lead_id' => $lead->getKey(),
                    'booked_at' => now(),
                    'updated_at' => now(),
                ]);

            if ($claimed === 0) {
                throw new RuntimeException('That slot has just been taken.');
            }

            // Through the one action that owns a status change, so the
            // booking fires LeadStatusChanged and lands in the activity log
            // like every other move along the pipeline (CLAUDE.md). A raw
            // save here left a bare "updated" entry next to the booking.
            $this->status->handle($lead, LeadStatus::VisitBooked);

            $slot->refresh();

            activity()
                ->performedOn($lead)
                ->withProperties([
                    'slot' => $slot->ulid,
                    'starts_at' => $slot->starts_at->toIso8601String(),
                    'engineer_id' => $slot->user_id,
                ])
                ->log('site visit booked');

            return $slot;
        });

        // Outside the transaction: a mail failure must not undo the booking,
        // and the booking is what the engineer's day depends on.
        // False when they left no email: the screen then asks somebody to call.
        $notified = $this->messages->send(VisitMessage::about(MessageKind::VisitBooked, $lead, $booked));

        SiteVisitBooked::dispatch($lead, $booked, $notified);

        return $booked;
    }
}
