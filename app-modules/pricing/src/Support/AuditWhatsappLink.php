<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use App\Support\SiteChrome;
use Finishing\Core\ValueObjects\Money;
use Finishing\Pricing\Models\QuoteAudit;

/** The wa.me link that opens a chat with the audit already written in it. */
final class AuditWhatsappLink
{
    public function __construct(private readonly SiteChrome $chrome) {}

    public function for(QuoteAudit $audit): ?string
    {
        $href = $this->chrome->whatsappHref();

        return $href === null ? null : $href.'?text='.rawurlencode($this->text($audit));
    }

    public function text(QuoteAudit $audit): string
    {
        $result = $audit->result();
        $money = static fn (int $piasters): string => Money::fromPiasters($piasters)->format(withCurrency: false);

        $lines = [
            __('auditor.wa.hello'),
            __('auditor.wa.unit', ['area' => $audit->area, 'state' => $audit->unit_state->label()]),
            __('auditor.wa.level', ['tier' => $audit->tier->label(), 'rooms' => $audit->rooms, 'bathrooms' => $audit->bathrooms, 'ac' => $audit->ac_units]),
            __('auditor.wa.place', ['place' => $audit->location?->label() ?? __('auditor.wa.noPlace')]),
            __('auditor.wa.cost', ['min' => $money($result->costPlusMin), 'max' => $money($result->costPlusMax)]),
            __('auditor.wa.hidden', ['amount' => $money($audit->hidden_total)]),
            $audit->competitor_quote === null ? null : __('auditor.wa.quote', ['amount' => $money($audit->competitor_quote)]),
            __('auditor.wa.code', ['code' => $audit->audit_code]),
            __('auditor.wa.bye'),
        ];

        return implode("\n", array_filter($lines, is_string(...)));
    }
}
