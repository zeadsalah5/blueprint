<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Carbon\CarbonImmutable;
use Finishing\Aftercare\Enums\AftercareFeature;
use Finishing\Aftercare\Mail\ReviewInvitation;
use Finishing\Aftercare\Models\ReviewRequest;
use Finishing\Aftercare\Settings\AftercareSettings;
use Finishing\Core\Actions\Action;
use Finishing\Core\Support\MailReadiness;
use Finishing\Projects\Contracts\ProjectDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Asks each customer once for a Google review, a few days after the handover.
 *
 * Every customer is asked, and nothing is offered in return. Google forbids
 * both asking only the happy ones and rewarding a review.
 */
final class SendReviewRequests implements Action
{
    /** Opened late, this must not write to everyone from last year. */
    private const int OLDEST_DAYS = 30;

    public function __construct(
        private readonly ProjectDirectory $projects,
        private readonly AftercareSettings $settings,
        private readonly MailReadiness $mail,
    ) {}

    public function handle(): int
    {
        $link = $this->settings->review_url;

        if (blank($link) || ! AftercareFeature::ReviewRequests->isOn() || ! $this->mail->isReady()) {
            return 0;
        }

        $today = CarbonImmutable::now('Africa/Cairo')->startOfDay();
        $sent = 0;

        foreach ($this->projects->handedOver($today->subDays($this->settings->review_after_days), $today->subDays(self::OLDEST_DAYS)) as $project) {
            if ($project->customerEmail === null) {
                continue;
            }

            // Written down first, in the row that can exist once.
            $sent += DB::transaction(static function () use ($project, $link): int {
                if (! ReviewRequest::query()->createOrFirst(['project_id' => $project->id])->wasRecentlyCreated) {
                    return 0;
                }

                Mail::to((string) $project->customerEmail)->locale('ar')->queue((new ReviewInvitation($project->customerName, (string) $link))->afterCommit());

                return 1;
            });
        }

        return $sent;
    }
}
