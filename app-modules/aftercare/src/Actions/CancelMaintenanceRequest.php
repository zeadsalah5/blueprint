<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Enums\VisitStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Closes a request nobody will work on. A customer may until a visit is set; after that it takes a call to the office. */
final class CancelMaintenanceRequest implements Action
{
    public function handle(MaintenanceRequest $request, Customer|User $by, ?string $reason = null): void
    {
        DB::transaction(static function () use ($request, $by, $reason): void {
            $locked = MaintenanceRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $visit = $locked->visit;

            if ($by instanceof Customer && $locked->customer_id !== $by->id) {
                throw new AftercareRefused(AftercareProblem::NotYours);
            }

            if (! $locked->status->isOpen() || ($by instanceof Customer && $visit !== null)) {
                throw new AftercareRefused(AftercareProblem::NotAllowed);
            }

            $visit?->update(['standing_for' => null, 'status' => VisitStatus::Cancelled]);
            $locked->update([
                'status' => MaintenanceStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => blank($reason) ? null : Str::limit(trim((string) $reason), 490),
            ]);

            AftercareLog::record(AftercareNews::RequestCancelled, $locked, ['by' => $by instanceof Customer ? 'customer' : 'office', 'visit' => $visit?->id], $by);
        });

        $request->refresh();
    }
}
