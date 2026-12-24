<?php

declare(strict_types=1);

namespace Finishing\Sales\Mail;

use Finishing\Sales\Enums\ResponseKind;
use Finishing\Sales\Filament\Resources\QuotationResource;
use Finishing\Sales\Models\Quotation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the agent the customer has answered. Staff mail, so Arabic only. */
class CustomerAnswered extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Quotation $quotation,
        public ResponseKind $kind,
        public ?string $answer,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline().' — '.$this->quotation->reference);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.quotation-answered', with: [
            'headline' => $this->headline(),
            'url' => QuotationResource::getUrl('edit', ['record' => $this->quotation], panel: 'admin'),
        ]);
    }

    private function headline(): string
    {
        return match ($this->kind) {
            ResponseKind::Accepted => 'العميل وافق على عرض السعر',
            ResponseKind::Rejected => 'العميل رفض عرض السعر',
            ResponseKind::ChangesRequested => 'العميل طلب تعديل في عرض السعر',
        };
    }
}
