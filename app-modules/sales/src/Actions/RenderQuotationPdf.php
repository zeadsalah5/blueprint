<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\PdfRenderer;
use Finishing\Sales\Models\QuotationVersion;

/** One version as a PDF, with the materials the reader has chosen. Never stored: the rows are the record. */
final class RenderQuotationPdf implements Action
{
    public function __construct(
        private readonly PdfRenderer $pdf,
        private readonly CalculateQuotationTotal $totals,
    ) {}

    /**
     * @param  array<string, string>|null  $choices  null uses what the customer accepted, or the defaults
     */
    public function handle(QuotationVersion $version, ?array $choices = null): string
    {
        $choices ??= $version->response?->choiceMap() ?? [];
        $previous = app()->getLocale();
        app()->setLocale($version->quotation->locale);

        try {
            return $this->pdf->render('pdf.quotation', [
                'quotation' => $version->quotation,
                'version' => $version,
                'totals' => $this->totals->handle($version, $choices),
            ]);
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function fileName(QuotationVersion $version): string
    {
        return strtolower($version->quotation->reference).'-v'.$version->number.'.pdf';
    }
}
