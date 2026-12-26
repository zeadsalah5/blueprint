<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\PdfRenderer;
use Finishing\Projects\Models\Payment;
use Finishing\Projects\Support\ProjectBalance;

/** The receipt for one payment, always in Arabic. A reversed one says so across the top. */
final class RenderReceiptPdf implements Action
{
    public function __construct(private readonly PdfRenderer $pdf) {}

    public function handle(Payment $payment): string
    {
        $previous = app()->getLocale();
        app()->setLocale('ar');

        try {
            return $this->pdf->render('pdf.payment-receipt', [
                'payment' => $payment->loadMissing(['request.payments', 'project.customer']),
                'balance' => ProjectBalance::of($payment->project),
            ]);
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function fileName(Payment $payment): string
    {
        return strtolower($payment->reference).'.pdf';
    }
}
