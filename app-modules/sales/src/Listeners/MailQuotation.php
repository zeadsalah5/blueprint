<?php

declare(strict_types=1);

namespace Finishing\Sales\Listeners;

use Finishing\Sales\Events\QuotationSent;
use Finishing\Sales\Mail\QuotationReady;
use Finishing\Sales\Models\Quotation;
use Illuminate\Support\Facades\Mail;

final class MailQuotation
{
    public function handle(QuotationSent $event): void
    {
        $quotation = Quotation::query()->find($event->quotationId);
        $version = $quotation?->sentVersion();

        if ($quotation === null || $version === null || $quotation->customer_email === null) {
            return;
        }

        Mail::to($quotation->customer_email)->locale($quotation->locale)->queue(new QuotationReady($version));
    }
}
