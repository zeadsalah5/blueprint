<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\PdfRenderer;
use Finishing\Pricing\Models\Estimate;

/**
 * One saved estimate as a PDF, in the language the visitor used.
 *
 * Rendered when asked for and never stored: the estimate's own rows are the
 * record, and a file beside them could only go stale or go missing.
 */
final class RenderEstimatePdf implements Action
{
    public function __construct(private readonly PdfRenderer $pdf) {}

    public function handle(Estimate $estimate): string
    {
        $estimate->loadMissing('items');
        $previous = app()->getLocale();
        app()->setLocale($estimate->locale);

        try {
            return $this->pdf->render('pdf.estimate', ['estimate' => $estimate, 'result' => $estimate->result()]);
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function fileName(Estimate $estimate): string
    {
        return 'estimate-'.substr($estimate->ulid, -8).'.pdf';
    }
}
