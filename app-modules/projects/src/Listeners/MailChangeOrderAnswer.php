<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Projects\Events\ChangeOrderAnswered;
use Finishing\Projects\Mail\ChangeOrderAnswer;
use Finishing\Projects\Models\ChangeOrder;
use Illuminate\Support\Facades\Mail;

/** To the project manager. */
final class MailChangeOrderAnswer
{
    public function handle(ChangeOrderAnswered $event): void
    {
        $order = ChangeOrder::query()->with('project')->find($event->changeOrderId);
        $email = $order?->project->manager?->email;

        if ($order === null || blank($email)) {
            return;
        }

        Mail::to($email)->locale('ar')->queue((new ChangeOrderAnswer($order))->afterCommit());
    }
}
