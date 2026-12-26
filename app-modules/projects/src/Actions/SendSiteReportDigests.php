<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Core\Support\MailReadiness;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Enums\NotificationFeature;
use Finishing\Notifications\Support\DateWords;
use Finishing\Projects\Models\DailyReport;
use Finishing\Projects\Models\Project;
use Illuminate\Support\Facades\DB;

/**
 * One message an evening to each customer whose site reported, however many reports came in.
 *
 * What arrives after it, from a phone that had no signal, goes with the next
 * evening's. Anything older than two days is let go.
 */
final class SendSiteReportDigests implements Action
{
    public function __construct(
        private readonly CustomerMessages $messages,
        private readonly MailReadiness $mail,
    ) {}

    public function handle(): int
    {
        if (! NotificationFeature::CustomerMessages->isOn() || ! PanelFeature::ClientPortal->isOpen() || ! $this->mail->isReady()) {
            return 0;
        }

        $new = DailyReport::query()->whereNull('digested_at')->where('created_at', '>=', now()->subDays(2));
        $projects = Project::query()->with('customer')->whereKey((clone $new)->select('project_id'))->get();
        $today = now('Africa/Cairo');
        $sent = 0;

        foreach ($projects as $project) {
            $sent += DB::transaction(function () use ($project, $new, $today): int {
                // Two runs at once: the second waits here, and then finds nothing left.
                Project::query()->whereKey($project->id)->lockForUpdate()->first();

                if (DailyReport::query()->where('project_id', $project->id)->where('digested_at', '>=', $today->copy()->startOfDay()->utc())->exists()
                    || (clone $new)->where('project_id', $project->id)->update(['digested_at' => now()]) === 0) {
                    return 0;
                }

                $this->messages->send(new OutgoingMessage(MessageKind::SiteReport, $project->customer->email, [
                    'reference' => $project->reference,
                    'date' => DateWords::of($today, 'ar', 'l j F'),
                ], $project->customer_id, route('filament.portal.project', $project->ulid)));

                return 1;
            });
        }

        return $sent;
    }
}
