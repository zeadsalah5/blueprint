<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Sales\Actions\CalculateQuotationTotal;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Enums\ResponseKind;
use Finishing\Sales\Events\QuotationAnswered;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Models\QuotationResponse;
use Finishing\Sales\Models\QuotationVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** What accepting, rejecting and asking for changes have in common. */
final class AnswerRecorder
{
    public function __construct(private readonly CalculateQuotationTotal $totals) {}

    /**
     * @param  array<string, string>  $choices
     */
    public function record(QuotationVersion $version, ResponseKind $kind, array $choices, ?string $message, ?string $ip): QuotationResponse
    {
        $message = trim((string) $message);

        if ($kind->needsMessage() && $message === '') {
            throw new QuotationRefused(QuotationProblem::ReasonMissing);
        }

        return DB::transaction(function () use ($version, $kind, $choices, $message, $ip): QuotationResponse {
            // The lock makes a double tap wait, then find the offer answered.
            $quotation = Quotation::query()->whereKey($version->quotation_id)->lockForUpdate()->firstOrFail();

            if (! $quotation->status->canBeAnswered()) {
                throw new QuotationRefused(QuotationProblem::Answered);
            }

            if ($quotation->sentVersion()?->is($version) !== true) {
                throw new QuotationRefused(QuotationProblem::Superseded);
            }

            if ($version->isExpired()) {
                throw new QuotationRefused(QuotationProblem::Expired);
            }

            $totals = $this->totals->handle($version, $choices);

            $response = new QuotationResponse([
                'kind' => $kind,
                'message' => $message === '' ? null : $message,
                'choices' => $totals->choiceList(),
                'subtotal' => $totals->subtotal,
                'tax' => $totals->tax,
                'total' => $totals->total,
                'ip' => $ip,
            ]);
            $response->setAttribute('quotation_version_id', $version->id);
            $response->save();

            $quotation->update(['status' => $kind->status()]);

            $event = new QuotationAnswered($quotation->id, $quotation->reference, $version->number, $kind->value, $response->total, $response->message);

            activity()->performedOn($quotation)->event($event->name())
                ->withProperties($event->payload())->log('رد العميل على عرض السعر');

            DB::afterCommit(static fn () => Event::dispatch($event));

            return $response;
        });
    }
}
