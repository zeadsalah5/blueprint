<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Crm\Contracts\LeadQuotations;
use Finishing\Sales\Actions\CreateQuotation;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Filament\Resources\QuotationResource;
use Finishing\Sales\Models\Quotation;

final class PanelQuotations implements LeadQuotations
{
    public function isAvailable(): bool
    {
        return true;
    }

    public function url(int $leadId): ?string
    {
        $quotation = Quotation::query()->where('lead_id', $leadId)->latest('id')->first();

        return $quotation === null ? null : QuotationResource::getUrl('edit', ['record' => $quotation]);
    }

    public function start(int $leadId, ?int $userId): ?string
    {
        try {
            $quotation = app(CreateQuotation::class)->handle($leadId, $userId);
        } catch (QuotationRefused) {
            return null;
        }

        return QuotationResource::getUrl('edit', ['record' => $quotation]);
    }
}
