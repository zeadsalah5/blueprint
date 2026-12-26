<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Core\Actions\Action;
use Illuminate\Support\Facades\DB;

/** Tells the customer what a repair costs. It can be changed until they say yes. */
final class PriceMaintenance implements Action
{
    /** @param int $price In piasters, tax included. */
    public function handle(MaintenanceRequest $request, int $price, ?int $userId): void
    {
        DB::transaction(static function () use ($request, $price, $userId): void {
            $locked = MaintenanceRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if ($price < 1 || $locked->coverage !== Coverage::Paid || ! $locked->status->canBePriced()) {
                throw new AftercareRefused(AftercareProblem::NotAllowed);
            }

            $locked->update([
                'price' => $price,
                'priced_at' => now(),
                'priced_by' => $userId,
                'status' => MaintenanceStatus::AwaitingCustomer,
                'answered_at' => null,
                'answer_ip' => null,
                'answer_user_agent' => null,
                'decline_reason' => null,
            ]);

            AftercareLog::record(AftercareNews::RequestPriced, $locked, ['price' => $price]);
        });

        $request->refresh();
    }
}
