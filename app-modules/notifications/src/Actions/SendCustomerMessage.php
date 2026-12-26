<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\MessageText;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageStatus;
use Finishing\Notifications\Enums\NotificationFeature;
use Finishing\Notifications\Mail\CustomerMail;
use Finishing\Notifications\Models\CustomerNotification;
use Finishing\Notifications\Models\MessageLog;
use Finishing\Notifications\Models\NotificationPreference;
use Finishing\Notifications\Support\StopLink;
use Finishing\Notifications\Support\TemplateBook;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Fills the template in, puts it in the portal's list, and emails it unless the customer said not to. */
final class SendCustomerMessage implements Action, CustomerMessages
{
    public function __construct(private readonly TemplateBook $templates) {}

    public function handle(OutgoingMessage $message): ?MessageLog
    {
        $text = $this->templates->current($message->kind, $message->locale)->fill($message->words);

        return DB::transaction(function () use ($message, $text): ?MessageLog {
            $this->list($message, $text);

            if (blank($message->email) || ! self::wantsEmail($message)) {
                return null;
            }

            $log = MessageLog::query()->create([
                'kind' => $message->kind,
                'customer_id' => $message->customerId,
                'email' => $message->email,
                'locale' => $message->locale,
                'subject' => Str::limit($text->subject, 240, '…'),
                'payload' => [
                    'body' => $text->body,
                    'note' => $text->note,
                    'url' => $message->url,
                    'button' => $message->url === null ? null : $this->templates->button($message->kind, $message->locale),
                    'stop' => $this->stopLink($message),
                    'paper' => $message->paper,
                    'paper_id' => $message->paperId,
                ],
                'status' => MessageStatus::Waiting,
            ]);

            Mail::to($message->email)->locale($message->locale)->queue((new CustomerMail($log))->afterCommit());

            return $log;
        });
    }

    public function send(OutgoingMessage $message): bool
    {
        return $this->handle($message) !== null;
    }

    private function list(OutgoingMessage $message, MessageText $text): void
    {
        if ($message->customerId === null || ! $message->kind->isAboutProject()
            || ! NotificationFeature::CustomerMessages->isOn() || ! PanelFeature::ClientPortal->isOpen()) {
            return;
        }

        CustomerNotification::query()->create([
            'customer_id' => $message->customerId,
            'kind' => $message->kind,
            'title' => Str::limit($text->subject, 240, '…'),
            'url' => $message->url,
        ]);
    }

    private static function wantsEmail(OutgoingMessage $message): bool
    {
        $topic = $message->kind->topic();

        return $topic === null || $message->customerId === null || NotificationPreference::allowsEmail($message->customerId, $topic);
    }

    private function stopLink(OutgoingMessage $message): ?string
    {
        $topic = $message->kind->topic();
        $customer = $topic === null || $message->customerId === null ? null : Customer::query()->withTrashed()->find($message->customerId);

        return $topic === null || $customer === null ? null : StopLink::for($customer, $topic);
    }
}
