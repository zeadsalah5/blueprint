<?php

declare(strict_types=1);

namespace Finishing\Sales\Listeners;

use Finishing\Notifications\Contracts\StaffAlerts;
use Finishing\Sales\Events\QuotationOpened;
use Finishing\Sales\Filament\Resources\QuotationResource;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Support\QuotationAgent;

/** The best moment to call. */
final class TellAgentQuotationOpened
{
    public function __construct(
        private readonly QuotationAgent $agents,
        private readonly StaffAlerts $alerts,
    ) {}

    public function handle(QuotationOpened $event): void
    {
        $quotation = Quotation::query()->find($event->quotationId);
        $agent = $quotation === null ? null : $this->agents->of($quotation);

        if ($quotation !== null && $agent !== null) {
            $this->alerts->tell([$agent], 'العميل فتح عرض السعر: '.$quotation->customer_name, $quotation->reference.' — نسخة '.$event->version,
                QuotationResource::getUrl('edit', ['record' => $quotation], panel: 'admin'));
        }
    }
}
