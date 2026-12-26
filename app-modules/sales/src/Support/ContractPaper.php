<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Notifications\Contracts\MessagePaper;
use Finishing\Sales\Actions\RenderContractPdf;
use Finishing\Sales\Models\Contract;
use Illuminate\Mail\Mailables\Attachment;

final class ContractPaper implements MessagePaper
{
    public function __construct(private readonly RenderContractPdf $render) {}

    public function attachment(int $id): Attachment
    {
        $contract = Contract::query()->findOrFail($id);

        return Attachment::fromData(fn (): string => $this->render->handle($contract), RenderContractPdf::fileName($contract))->withMime('application/pdf');
    }
}
