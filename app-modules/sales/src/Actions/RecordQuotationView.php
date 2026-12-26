<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Events\QuotationOpened;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Models\QuotationView;
use Illuminate\Support\Facades\Event;

/** Counts one opening. WhatsApp and the others fetch a link to draw its preview; that is not the customer. */
final class RecordQuotationView implements Action
{
    public function handle(QuotationVersion $version, ?string $userAgent): ?QuotationView
    {
        if (preg_match('/bot|crawl|spider|preview|whatsapp|facebookexternalhit|telegram/i', (string) $userAgent) === 1) {
            return null;
        }

        $view = $version->views()->create();

        if ($version->views()->count() === 1) {
            Event::dispatch(new QuotationOpened($version->quotation_id, $version->quotation->reference, $version->number));
        }

        return $view;
    }
}
