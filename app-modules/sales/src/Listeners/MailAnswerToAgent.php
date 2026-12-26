<?php

declare(strict_types=1);

namespace Finishing\Sales\Listeners;

use Finishing\Identity\Models\User;
use Finishing\Notifications\Contracts\StaffAlerts;
use Finishing\Sales\Enums\ResponseKind;
use Finishing\Sales\Events\QuotationAnswered;
use Finishing\Sales\Filament\Resources\QuotationResource;
use Finishing\Sales\Mail\CustomerAnswered;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Support\QuotationAgent;
use Illuminate\Support\Facades\Mail;

/** To whoever holds the lead now, or else whoever wrote the quotation. */
final class MailAnswerToAgent
{
    public function __construct(
        private readonly QuotationAgent $agents,
        private readonly StaffAlerts $alerts,
    ) {}

    public function handle(QuotationAnswered $event): void
    {
        $quotation = Quotation::query()->find($event->quotationId);

        if ($quotation === null) {
            return;
        }

        $agent = $this->agents->of($quotation);

        if ($agent instanceof User) {
            $mail = new CustomerAnswered($quotation, ResponseKind::from($event->kind), $event->message);
            Mail::to($agent->email)->locale('ar')->queue($mail);
            $this->alerts->tell([$agent], $mail->headline(), $quotation->customer_name.' — '.$quotation->reference,
                QuotationResource::getUrl('edit', ['record' => $quotation], panel: 'admin'));
        }
    }
}
