<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\CoverageBasis;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Core\Actions\Action;
use Illuminate\Support\Facades\DB;

/** The office overrules the certificate, and says why. Whatever becomes paid needs a price, and the customer's yes to it. */
final class ChangeCoverage implements Action
{
    public function handle(MaintenanceRequest $request, Coverage $coverage, string $reason): void
    {
        DB::transaction(static function () use ($request, $coverage, $reason): void {
            $locked = MaintenanceRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->isOpen() || $locked->coverage === $coverage) {
                throw new AftercareRefused(AftercareProblem::NotAllowed);
            }

            $isScheduled = $locked->status === MaintenanceStatus::Scheduled;

            // Nobody is sent to a home for money that was not agreed to.
            if ($isScheduled && $coverage === Coverage::Paid) {
                throw new AftercareRefused(AftercareProblem::VisitOpen);
            }

            $locked->update([
                'coverage' => $coverage,
                'coverage_basis' => CoverageBasis::Office,
                'coverage_reason' => trim($reason),
                'status' => match (true) {
                    $coverage === Coverage::Paid => MaintenanceStatus::NeedsPrice,
                    $isScheduled => MaintenanceStatus::Scheduled,
                    default => MaintenanceStatus::Ready,
                },
                'price' => null,
                'priced_at' => null,
                'priced_by' => null,
                'answered_at' => null,
                'answer_ip' => null,
                'answer_user_agent' => null,
                'decline_reason' => null,
            ]);

            AftercareLog::record(AftercareNews::CoverageChanged, $locked, ['coverage' => $coverage->value, 'reason' => trim($reason)]);
        });

        $request->refresh();
    }
}
