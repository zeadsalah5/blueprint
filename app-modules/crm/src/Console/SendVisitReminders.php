<?php

declare(strict_types=1);

namespace Finishing\Crm\Console;

use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Notifications\VisitReminder;
use Illuminate\Console\Command;
use Illuminate\Notifications\AnonymousNotifiable;

/**
 * Reminds customers of a site visit today or tomorrow.
 *
 * A scheduled command rather than a delayed job, because this host runs no
 * long-lived process: the queue is drained by `queue:work --stop-when-empty`
 * once a minute, and a job delayed by three days would sit in a table nobody
 * guarantees to wake for (CLAUDE.md, host constraints).
 */
final class SendVisitReminders extends Command
{
    protected $signature = 'crm:send-visit-reminders';

    protected $description = 'Remind customers of a site visit today or tomorrow';

    public function handle(): int
    {
        $due = EngineerSlot::query()
            ->whereNotNull('lead_id')
            ->whereNull('reminded_at')
            // To the end of tomorrow in Cairo, so a visit tomorrow afternoon
            // is announced this morning and not on the day itself.
            ->whereBetween('starts_at', [now(), now('Africa/Cairo')->addDay()->endOfDay()->utc()])
            ->with('lead')
            ->get();

        $sent = 0;

        foreach ($due as $slot) {
            $lead = $slot->lead;

            if ($lead === null) {
                continue;
            }

            // Stamped before sending, not after: this command runs from cron
            // and a mail server that is refusing connections would otherwise
            // make every tick try the whole backlog again. A reminder that
            // fails is retried by the queue, which knows how to stop.
            $slot->forceFill(['reminded_at' => now()])->save();

            $routes = [];

            if ($lead->email !== null && $lead->email !== '') {
                $routes['mail'] = $lead->email;
            }

            $whatsapp = $lead->whatsapp ?? $lead->phone;

            if ($whatsapp !== '') {
                $routes['whatsapp'] = $whatsapp;
            }

            if ($routes === []) {
                $this->warn("No way to reach {$lead->reference}.");

                continue;
            }

            $notifiable = new AnonymousNotifiable;

            foreach ($routes as $channel => $route) {
                $notifiable->route($channel, $route);
            }

            $notifiable->notify((new VisitReminder($lead, $slot))->locale($lead->locale ?? 'ar'));

            $sent++;
        }

        $this->info("Reminded {$sent} of {$due->count()} due.");

        return self::SUCCESS;
    }
}
