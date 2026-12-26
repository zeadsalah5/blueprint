<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Core\Enums\PanelFeature;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Contracts\StaffAlerts;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Projects\Events\MessagePosted;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Mail\MessageForManager;
use Finishing\Projects\Models\ProjectMessage;
use Illuminate\Support\Facades\Mail;

/** One email until the other side has read, however many messages follow. */
final class MailProjectMessage
{
    public function __construct(
        private readonly CustomerMessages $messages,
        private readonly StaffAlerts $alerts,
    ) {}

    public function handle(MessagePosted $event): void
    {
        $message = $event->isFirstUnread ? ProjectMessage::query()->with('project')->find($event->messageId) : null;

        if ($message === null) {
            return;
        }

        if ($message->isFromCustomer()) {
            $manager = $message->project->manager;

            if ($manager !== null && $manager->is_active) {
                Mail::to($manager->email)->locale('ar')->queue((new MessageForManager($message->project))->afterCommit());
                $this->alerts->tell([$manager], 'رسالة جديدة من العميل', $message->project->reference,
                    ProjectResource::getUrl('view', ['record' => $message->project], panel: 'admin'));
            }

            return;
        }

        // While the portal is closed the link would open nothing.
        if (PanelFeature::ClientPortal->isOpen()) {
            $project = $message->project;
            $this->messages->send(new OutgoingMessage(MessageKind::ProjectMessage, $project->customer->email, ['reference' => $project->reference],
                $project->customer_id, route('filament.portal.project', $project->ulid).'#messages'));
        }
    }
}
