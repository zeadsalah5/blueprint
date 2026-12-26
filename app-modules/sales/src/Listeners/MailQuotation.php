<?php

declare(strict_types=1);

namespace Finishing\Sales\Listeners;

use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Support\DateWords;
use Finishing\Sales\Events\QuotationSent;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Support\QuotationLink;

final class MailQuotation
{
    public function __construct(private readonly CustomerMessages $messages) {}

    public function handle(QuotationSent $event): void
    {
        $quotation = Quotation::query()->find($event->quotationId);
        $version = $quotation?->sentVersion();

        if ($quotation === null || $version === null || $quotation->customer_email === null) {
            return;
        }

        $this->messages->send(new OutgoingMessage(MessageKind::QuotationSent, $quotation->customer_email, [
            'name' => $quotation->customer_name,
            'reference' => $quotation->reference,
            'date' => $version->expires_at === null ? '' : DateWords::of($version->expires_at, $quotation->locale, 'j F Y'),
        ], url: QuotationLink::for($quotation), locale: $quotation->locale));
    }
}
