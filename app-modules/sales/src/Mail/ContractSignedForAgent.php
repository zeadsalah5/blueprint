<?php

declare(strict_types=1);

namespace Finishing\Sales\Mail;

use Finishing\Sales\Filament\Resources\ContractResource;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Support\Amount;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Staff mail, so Arabic only. */
class ContractSignedForAgent extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Contract $contract) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'العميل وقّع العقد — '.$this->contract->reference);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contract-signed', with: [
            'total' => Amount::text($this->contract->total, 'ar'),
            'url' => ContractResource::getUrl('view', ['record' => $this->contract], panel: 'admin'),
        ]);
    }
}
