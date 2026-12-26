<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Notifications\Contracts\StaffAlerts;
use Finishing\Projects\Events\ChangeOrderAnswered;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Mail\ChangeOrderAnswer;
use Finishing\Projects\Models\ChangeOrder;
use Illuminate\Support\Facades\Mail;

/** To the project manager. */
final class MailChangeOrderAnswer
{
    public function __construct(private readonly StaffAlerts $alerts) {}

    public function handle(ChangeOrderAnswered $event): void
    {
        $order = ChangeOrder::query()->with('project')->find($event->changeOrderId);
        $manager = $order?->project->manager;

        if ($order === null || $manager === null) {
            return;
        }

        $mail = new ChangeOrderAnswer($order);
        Mail::to($manager->email)->locale('ar')->queue($mail->afterCommit());
        $this->alerts->tell([$manager], $mail->headline(), $order->reference.' — '.$order->title,
            ProjectResource::getUrl('view', ['record' => $order->project], panel: 'admin'));
    }
}
