<?php

declare(strict_types=1);

namespace Finishing\Projects\Mail;

use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Models\ChangeOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the project manager what the customer decided. Staff mail, so Arabic only. */
class ChangeOrderAnswer extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public ChangeOrder $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline().' — '.$this->order->reference);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.change-order-answer', with: [
            'headline' => $this->headline(),
            'url' => ProjectResource::getUrl('view', ['record' => $this->order->project], panel: 'admin'),
        ]);
    }

    private function headline(): string
    {
        return $this->order->status === ChangeOrderStatus::Rejected ? 'العميل رفض أمر التغيير' : 'العميل وافق على أمر التغيير';
    }
}
