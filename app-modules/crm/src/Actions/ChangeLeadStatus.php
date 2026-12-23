<?php

declare(strict_types=1);

namespace Finishing\Crm\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Events\LeadStatusChanged;
use Finishing\Crm\Models\Lead;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;

/**
 * Moves a lead along the pipeline.
 *
 * An Action rather than a Filament form save, because a status change is a
 * state change: it belongs in a transaction, it fires a domain event, and it
 * has to reach the activity log (CLAUDE.md). The kanban board and the edit
 * screen both call this, so the two cannot drift.
 *
 * **A loss needs a reason.** Enforced here and not only in the form, because
 * the form is one of several ways in — and a pipeline that cannot say why it
 * loses work teaches the company nothing. The reason is cleared again when a
 * lead comes back from lost, so a stale explanation never sits on a live row.
 */
final class ChangeLeadStatus implements Action
{
    public function handle(Lead $lead, LeadStatus $to, ?string $reason = null): Lead
    {
        $from = $lead->status;

        if ($from === $to && ! $to->requiresReason()) {
            return $lead;
        }

        $reason = $reason === null ? null : trim($reason);

        if ($to->requiresReason() && ($reason === null || $reason === '')) {
            throw new InvalidArgumentException('A lost lead needs a reason.');
        }

        $event = DB::transaction(static function () use ($lead, $from, $to, $reason): LeadStatusChanged {
            $lead->status = $to;

            // Only a loss carries a reason; anything else clears it so an old
            // explanation cannot outlive the outcome it explained.
            $lead->lost_reason = $to->requiresReason() ? $reason : null;

            $lead->save();

            $event = new LeadStatusChanged(
                leadId: (int) $lead->getKey(),
                ulid: $lead->ulid,
                reference: $lead->reference,
                from: $from->value,
                to: $to->value,
                reason: $lead->lost_reason,
            );

            activity()
                ->performedOn($lead)
                ->event($event->name())
                ->withProperties($event->payload())
                ->log('تغيير حالة الطلب');

            return $event;
        });

        Event::dispatch($event);

        return $lead;
    }
}
