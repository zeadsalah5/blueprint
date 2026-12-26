<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Projects\Models\PaymentRequest;

/** How much, and where to send it, stay behind the sign-in: a forged copy of this email has less to imitate. */
final class PaymentMessage
{
    public static function about(MessageKind $kind, PaymentRequest $request): OutgoingMessage
    {
        $project = $request->project;

        return new OutgoingMessage($kind, $project->customer->email, ['reference' => $request->reference, 'project' => $project->reference],
            $project->customer_id, route('filament.portal.project', $project->ulid).'#payments');
    }
}
