<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Mail\ContractCopy;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Support\ContractFiles;
use Illuminate\Support\Facades\Mail;

/** Files the signed PDF, then sends the customer their copy. Safe to run again: it is filed and sent once. */
final class ArchiveContract implements Action
{
    public function __construct(private readonly RenderContractPdf $pdf) {}

    public function handle(Contract $contract): void
    {
        if ($contract->status !== ContractStatus::Signed || $contract->pdf_path !== null) {
            return;
        }

        $contract->update(['pdf_path' => ContractFiles::store($contract, RenderContractPdf::fileName($contract), $this->pdf->handle($contract))]);

        Mail::to($contract->customer_email)->locale($contract->quotation->locale)->queue(new ContractCopy($contract));
    }
}
