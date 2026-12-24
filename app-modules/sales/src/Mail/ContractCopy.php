<?php

declare(strict_types=1);

namespace Finishing\Sales\Mail;

use Finishing\Sales\Actions\RenderContractPdf;
use Finishing\Sales\Models\Contract;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContractCopy extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Contract $contract) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('contract.mail.copySubject', ['reference' => $this->contract->reference]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contract-copy');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $contract = $this->contract;

        return [
            Attachment::fromData(
                static fn (): string => app(RenderContractPdf::class)->handle($contract),
                RenderContractPdf::fileName($contract),
            )->withMime('application/pdf'),
        ];
    }
}
