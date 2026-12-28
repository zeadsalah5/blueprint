<?php

declare(strict_types=1);

namespace Finishing\Crm\Listeners;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Events\LeadReceived;
use Finishing\Crm\Filament\Resources\LeadResource;
use Finishing\Crm\Mail\NewLeadForStaff;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * Rings the panel's bell and sends an email when a visitor sends a form, for
 * everyone who may open that lead. Queued: a visitor's request never waits on it or fails with
 * it. No name or number in it, since the lead itself is one click away.
 */
final class NotifyStaffOfLead implements ShouldQueue
{
    public function handle(LeadReceived $event): void
    {
        $lead = $event->selfService ? Lead::query()->find($event->leadId) : null;

        if ($lead === null) {
            return;
        }

        $notification = Notification::make()
            ->title("طلب جديد {$event->reference}")
            ->body(LeadSource::from($event->source)->label())
            ->icon('heroicon-o-inbox-arrow-down')
            ->actions([
                Action::make('open')
                    ->label('فتح الطلب')
                    ->url(LeadResource::getUrl('edit', ['record' => $lead], panel: 'admin'))
                    ->markAsRead(),
            ])
            ->toDatabase();

        User::query()->where('is_active', true)->with('roles')->get()
            ->filter(static fn (User $user): bool => $user->can('view', $lead))
            ->each(static function (User $user) use ($notification, $lead): void {
                // Now, because this is already the queue. The email is a job of
                // its own, so one refused address never rings a bell twice.
                $user->notifyNow($notification);
                Mail::to($user->email)->locale('ar')->queue(new NewLeadForStaff($lead));
            });
    }
}
