<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Core\Actions\Action;
use Illuminate\Support\Facades\DB;

/** Withdraws an issued certificate. Its QR code goes on working, and says so. */
final class CancelWarranty implements Action
{
    public function handle(Warranty $warranty, string $reason, ?int $userId): void
    {
        DB::transaction(static function () use ($warranty, $reason, $userId): void {
            $locked = Warranty::query()->whereKey($warranty->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== WarrantyStatus::Issued) {
                throw new AftercareRefused(AftercareProblem::NotAllowed);
            }

            $locked->update([
                'status' => WarrantyStatus::Cancelled,
                'standing_for' => null,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancel_reason' => trim($reason),
            ]);

            AftercareLog::record(AftercareNews::WarrantyCancelled, $locked, ['reason' => trim($reason)]);
        });

        $warranty->refresh();
    }
}
