<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Enums\QuotationStatus;
use Finishing\Sales\Events\QuotationSent;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Settings\SalesSettings;
use Finishing\Sales\Support\QuotationVisibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** Seals the draft and puts it in front of the customer. */
final class SendQuotation implements Action
{
    public function __construct(
        private readonly CalculateQuotationTotal $totals,
        private readonly SalesSettings $settings,
        private readonly QuotationVisibility $visibility,
        private readonly LeadDeals $leads,
    ) {}

    public function handle(Quotation $quotation): QuotationVersion
    {
        if (! $this->visibility->isPublic()) {
            throw new QuotationRefused(QuotationProblem::NotPublished);
        }

        $sent = DB::transaction(function () use ($quotation): QuotationVersion {
            $locked = Quotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isSigned()) {
                throw new QuotationRefused(QuotationProblem::AlreadySigned);
            }

            $draft = $locked->draft() ?? throw new QuotationRefused(QuotationProblem::NoDraft);

            // The signing code goes to this address, so there is no sending without it.
            if (filter_var((string) $locked->customer_email, FILTER_VALIDATE_EMAIL) === false) {
                throw new QuotationRefused(QuotationProblem::EmailMissing);
            }

            $this->assertComplete($draft);

            $draft->tax_rate = $this->settings->tax_rate;
            $totals = $this->totals->handle($draft);

            $draft->fill([
                'subtotal' => $totals->subtotal,
                'tax' => $totals->tax,
                'total' => $totals->total,
                'sent_at' => now(),
                // The whole of the last day counts, in Cairo.
                'expires_at' => now('Africa/Cairo')->addDays($this->settings->validity_days)->endOfDay()->utc(),
            ])->save();

            $locked->update(['status' => QuotationStatus::Sent]);

            // Accepted but never signed: this offer replaces it.
            $locked->contract()?->update(['status' => ContractStatus::Void]);
            $this->leads->markQuoted($locked->lead_id);

            $event = new QuotationSent($locked->id, $locked->reference, $draft->number, $draft->total);

            activity()->performedOn($locked)->event($event->name())
                ->withProperties($event->payload())->log('إرسال عرض سعر');

            DB::afterCommit(static fn () => Event::dispatch($event));

            return $draft;
        });

        $quotation->refresh();

        return $sent;
    }

    private function assertComplete(QuotationVersion $draft): void
    {
        $draft->loadMissing('sections.items.options');

        if ($draft->sections->isEmpty() || $draft->sections->contains(static fn ($section): bool => $section->items->isEmpty())) {
            throw new QuotationRefused(QuotationProblem::Empty);
        }

        foreach ($draft->sections as $section) {
            foreach ($section->items as $item) {
                if ($item->quantity_milli < 1 || $item->options->isEmpty() || $item->options->contains('unit_price', 0)) {
                    throw new QuotationRefused(QuotationProblem::Unpriced);
                }
            }
        }
    }
}
