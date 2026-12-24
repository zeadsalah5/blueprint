<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\PdfRenderer;
use Finishing\Pricing\Models\QuoteAudit;

/**
 * One audit as a PDF with every hidden item open. Rendered when asked for and
 * never stored. The customer's name is printed but not kept.
 */
final class RenderQuoteAuditPdf implements Action
{
    public function __construct(private readonly PdfRenderer $pdf) {}

    public function handle(QuoteAudit $audit, ?string $customerName = null): string
    {
        $previous = app()->getLocale();
        app()->setLocale($audit->locale);

        try {
            return $this->pdf->render('pdf.quote-audit', [
                'audit' => $audit,
                'result' => $audit->result(),
                'customerName' => $customerName,
            ]);
        } finally {
            app()->setLocale($previous);
        }
    }
}
