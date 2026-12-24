<?php

declare(strict_types=1);

namespace Finishing\Sales\Listeners;

use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Identity\Models\User;
use Finishing\Sales\Enums\ResponseKind;
use Finishing\Sales\Events\QuotationAnswered;
use Finishing\Sales\Mail\CustomerAnswered;
use Finishing\Sales\Models\Quotation;
use Illuminate\Support\Facades\Mail;

/** To whoever holds the lead now, or else whoever wrote the quotation. */
final class MailAnswerToAgent
{
    public function __construct(private readonly LeadDeals $leads) {}

    public function handle(QuotationAnswered $event): void
    {
        $quotation = Quotation::query()->find($event->quotationId);

        if ($quotation === null) {
            return;
        }

        $agent = User::query()->find($this->leads->find($quotation->lead_id)->assignedTo ?? $quotation->created_by);

        if ($agent instanceof User) {
            Mail::to($agent->email)->locale('ar')->queue(new CustomerAnswered($quotation, ResponseKind::from($event->kind), $event->message));
        }
    }
}
