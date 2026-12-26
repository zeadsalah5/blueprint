<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\PdfRenderer;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Settings\PaymentSettings;

/** A payment request on paper, always in Arabic. */
final class RenderPaymentRequestPdf implements Action
{
    public function __construct(private readonly PdfRenderer $pdf, private readonly PaymentSettings $settings) {}

    public function handle(PaymentRequest $request): string
    {
        $previous = app()->getLocale();
        app()->setLocale('ar');

        try {
            return $this->pdf->render('pdf.payment-request', [
                'request' => $request->loadMissing(['lines', 'payments', 'project']),
                'ways' => $this->settings->ways(),
                'instructions' => $this->settings->instructions,
            ]);
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function fileName(PaymentRequest $request): string
    {
        return strtolower($request->reference).'.pdf';
    }
}
