<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Carbon\CarbonImmutable;
use Finishing\Aftercare\Models\MaintenanceReminder;
use Finishing\Aftercare\Settings\AftercareSettings;
use Finishing\Aftercare\Support\AftercareAccess;
use Finishing\Core\Actions\Action;
use Finishing\Core\Support\MailReadiness;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Projects\Contracts\ProjectDirectory;
use Finishing\Projects\Data\ProjectFacts;
use Illuminate\Support\Facades\DB;

/**
 * Suggests a periodic check when one comes round, counted from the handover.
 *
 * One email a project, however many checks fall due, and once a round. A round
 * missed by more than a month is let go: listing a new check must not write to
 * everyone the company has ever worked for.
 */
final class SendMaintenanceReminders implements Action
{
    private const int LATEST_DAYS = 30;

    public function __construct(
        private readonly ProjectDirectory $projects,
        private readonly AftercareSettings $settings,
        private readonly MailReadiness $mail,
        private readonly CustomerMessages $messages,
    ) {}

    public function handle(): int
    {
        if ($this->settings->checks === [] || ! AftercareAccess::isOpen() || ! $this->mail->isReady()) {
            return 0;
        }

        $today = CarbonImmutable::now('Africa/Cairo')->startOfDay();
        $sent = 0;

        foreach ($this->projects->handedOver($today) as $project) {
            $sent += DB::transaction(function () use ($project, $today): int {
                $due = $this->due($project, $today);

                if ($due === []) {
                    return 0;
                }

                $this->messages->send(new OutgoingMessage(MessageKind::CheckDue, $project->customerEmail, [
                    'checks' => implode("\n", array_map(static fn (string $check): string => '• '.$check, $due)),
                ], $project->customerId, route('filament.portal.project', $project->ulid).'#aftercare'));

                return 1;
            });
        }

        return $sent;
    }

    /**
     * Writes each round down before it is mentioned.
     *
     * @return list<string> Names of the checks due now.
     */
    private function due(ProjectFacts $project, CarbonImmutable $today): array
    {
        $start = $project->handedOverOn ?? $today;
        $names = [];

        foreach ($this->settings->checks as $check) {
            $months = max(1, (int) $check['months']);
            $cycle = 0;

            while ($start->addMonthsNoOverflow($months * ($cycle + 1))->lessThanOrEqualTo($today)) {
                $cycle++;
            }

            if ($cycle === 0 || $start->addMonthsNoOverflow($months * $cycle)->diffInDays($today) > self::LATEST_DAYS) {
                continue;
            }

            $reminder = MaintenanceReminder::query()->createOrFirst(['project_id' => $project->id, 'check_key' => $check['key'], 'cycle' => $cycle]);

            if ($reminder->wasRecentlyCreated) {
                $names[] = $check['name'];
            }
        }

        return $names;
    }
}
