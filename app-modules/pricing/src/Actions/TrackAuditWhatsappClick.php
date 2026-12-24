<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Pricing\Events\QuoteAuditWhatsappClicked;
use Finishing\Pricing\Models\QuoteAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** Marks that the visitor went on to WhatsApp. Counted once, however often they click. */
final class TrackAuditWhatsappClick implements Action
{
    public function handle(QuoteAudit $audit): void
    {
        $event = DB::transaction(static function () use ($audit): ?QuoteAuditWhatsappClicked {
            $locked = QuoteAudit::query()->lockForUpdate()->findOrFail($audit->id);

            if ($locked->whatsapp_clicked) {
                return null;
            }

            $locked->update(['whatsapp_clicked' => true]);
            $event = new QuoteAuditWhatsappClicked($locked->id, $locked->audit_code);

            activity()->performedOn($locked)->event($event->name())->withProperties($event->payload())->log('ضغط على زر واتساب في كاشف المقايسات');

            return $event;
        });

        if ($event !== null) {
            Event::dispatch($event);
        }
    }
}
