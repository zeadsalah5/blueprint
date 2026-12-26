<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Support\ContractFiles;
use Finishing\Sales\Support\ContractPaper;

/** Files the signed PDF, then sends the customer their copy. Safe to run again: it is filed and sent once. */
final class ArchiveContract implements Action
{
    public function __construct(
        private readonly RenderContractPdf $pdf,
        private readonly CustomerMessages $messages,
    ) {}

    public function handle(Contract $contract): void
    {
        if ($contract->status !== ContractStatus::Signed || $contract->pdf_path !== null) {
            return;
        }

        $contract->update(['pdf_path' => ContractFiles::store($contract, RenderContractPdf::fileName($contract), $this->pdf->handle($contract))]);

        $this->messages->send(new OutgoingMessage(MessageKind::ContractSigned, $contract->customer_email, [
            'name' => $contract->customer_name, 'reference' => $contract->reference,
        ], customerId: $contract->customer_id, locale: $contract->quotation->locale, paper: ContractPaper::class, paperId: $contract->id));
    }
}
