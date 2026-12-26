<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Core\Enums\PanelFeature;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Projects\Events\ChangeOrderProposed;
use Finishing\Projects\Models\ChangeOrder;

/** To the customer, while the portal is open. A link to a closed page helps nobody. */
final class MailChangeOrder
{
    public function __construct(private readonly CustomerMessages $messages) {}

    public function handle(ChangeOrderProposed $event): void
    {
        $order = ChangeOrder::query()->with('project')->find($event->changeOrderId);
        $email = $order?->project->customer->email;

        if (! PanelFeature::ClientPortal->isOpen() || $order === null) {
            return;
        }

        $this->messages->send(new OutgoingMessage(MessageKind::ChangeOrder, $email, [
            'reference' => $order->reference, 'title' => $order->title,
        ], $order->project->customer_id, route('filament.portal.project', $order->project->ulid)));
    }
}
