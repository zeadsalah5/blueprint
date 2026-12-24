<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Core\Enums\PanelFeature;
use Finishing\Projects\Events\ChangeOrderProposed;
use Finishing\Projects\Mail\ChangeOrderForCustomer;
use Finishing\Projects\Models\ChangeOrder;
use Illuminate\Support\Facades\Mail;

/** To the customer, while the portal is open. A link to a closed page helps nobody. */
final class MailChangeOrder
{
    public function handle(ChangeOrderProposed $event): void
    {
        $order = ChangeOrder::query()->with('project')->find($event->changeOrderId);
        $email = $order?->project->customer->email;

        if (! PanelFeature::ClientPortal->isOpen() || $order === null || blank($email)) {
            return;
        }

        Mail::to($email)->locale('ar')->queue((new ChangeOrderForCustomer($order))->afterCommit());
    }
}
