<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Core\Enums\PanelFeature;
use Finishing\Projects\Events\MessagePosted;
use Finishing\Projects\Mail\MessageForCustomer;
use Finishing\Projects\Mail\MessageForManager;
use Finishing\Projects\Models\ProjectMessage;
use Illuminate\Support\Facades\Mail;

/** One email until the other side has read, however many messages follow. */
final class MailProjectMessage
{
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
            }

            return;
        }

        $email = $message->project->customer->email;

        // While the portal is closed the link would open nothing.
        if (PanelFeature::ClientPortal->isOpen() && filled($email)) {
            Mail::to($email)->locale('ar')->queue((new MessageForCustomer($message->project))->afterCommit());
        }
    }
}
