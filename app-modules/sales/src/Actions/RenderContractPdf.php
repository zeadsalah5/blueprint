<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\PdfRenderer;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Support\ContractFiles;

/** The contract as a PDF: the archived copy once there is one, and drawn from the rows before that. */
final class RenderContractPdf implements Action
{
    public function __construct(
        private readonly PdfRenderer $pdf,
        private readonly CalculateQuotationTotal $totals,
    ) {}

    public function handle(Contract $contract): string
    {
        $archived = $contract->pdf_path === null ? null : ContractFiles::read($contract->pdf_path);

        if ($archived !== null) {
            return $archived;
        }

        $signature = $contract->signature;
        $image = $signature === null ? null : ContractFiles::read($signature->image_path);

        // The contract is binding in Arabic, whichever language the site is read in.
        $previous = app()->getLocale();
        app()->setLocale('ar');

        try {
            return $this->pdf->render('pdf.contract', [
                'contract' => $contract,
                'version' => $contract->version,
                'totals' => $this->totals->handle($contract->version, $contract->response->choiceMap()),
                'signature' => $signature,
                'image' => $image === null ? null : 'data:image/png;base64,'.base64_encode($image),
            ]);
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function fileName(Contract $contract): string
    {
        return strtolower($contract->reference).'.pdf';
    }
}
