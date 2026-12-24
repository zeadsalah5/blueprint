<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Crm\Data\LeadAttribution;
use Finishing\Pricing\Data\QuoteAuditInput;
use Finishing\Pricing\Enums\LeadTier;
use Finishing\Pricing\Events\QuoteAuditSaved;
use Finishing\Pricing\Models\QuoteAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** Calculates one audit and keeps it, with the code sales will look it up by. */
final class SaveQuoteAudit implements Action
{
    /** No 0/O, 1/I/L: the code is read out and typed by hand. */
    private const string ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const int HIGH_INTENT_AREA = 140;

    public function __construct(private readonly CalculateQuoteAudit $calculate) {}

    public function handle(QuoteAuditInput $input, string $locale, ?LeadAttribution $attribution = null): QuoteAudit
    {
        $result = $this->calculate->handle($input);

        [$audit, $event] = DB::transaction(static function () use ($input, $result, $locale, $attribution): array {
            $audit = QuoteAudit::query()->create([
                'audit_code' => self::code(),
                'area' => $input->area,
                'unit_state' => $input->unitState,
                'tier' => $input->tier,
                'bathrooms' => $input->bathrooms,
                'rooms' => $input->rooms,
                'ac_units' => $input->acUnits,
                'has_elevator' => $input->hasElevator,
                'needs_aluminum' => $input->needsAluminum,
                'location' => $input->location,
                'competitor_quote' => $input->competitorQuote,
                'risk_level' => $result->risk?->level,
                'direct_cost' => $result->direct,
                'cost_plus_total' => $result->costPlus,
                'package_total' => $result->package,
                'hidden_total' => $result->hiddenTotal,
                'breakdown_json' => $result->toArray(),
                'lead_tier' => ($input->competitorQuote ?? 0) > 0 || $input->area >= self::HIGH_INTENT_AREA
                    ? LeadTier::HighIntent
                    : LeadTier::Standard,
                'whatsapp_clicked' => false,
                'utm_source' => $attribution?->utmSource,
                'utm_medium' => $attribution?->utmMedium,
                'utm_campaign' => $attribution?->utmCampaign,
                'locale' => $locale,
            ]);

            $event = new QuoteAuditSaved($audit->id, $audit->audit_code, $audit->cost_plus_total, $audit->hidden_total, $audit->lead_tier->value);

            activity()->performedOn($audit)->event($event->name())->withProperties($event->payload())->log('تقدير من كاشف المقايسات');

            return [$audit, $event];
        });

        Event::dispatch($event);

        return $audit;
    }

    /**
     * AUD-2612-K7M3QX. Six characters rather than four digits: the code also
     * names the row in the public tracking URL, so it must not be guessable.
     */
    private static function code(): string
    {
        do {
            $code = 'AUD-'.now('Africa/Cairo')->format('ym').'-';

            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (QuoteAudit::withTrashed()->where('audit_code', $code)->exists());

        return $code;
    }
}
