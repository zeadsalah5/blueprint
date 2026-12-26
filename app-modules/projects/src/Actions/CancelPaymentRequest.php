<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Takes a request back. Money recorded on it has to be reversed first, and a proof waiting on it answered. */
final class CancelPaymentRequest implements Action
{
    public function handle(PaymentRequest $request, string $reason, ?int $userId): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new ProjectRefused(ProjectProblem::Empty);
        }

        DB::transaction(static function () use ($request, $reason, $userId): void {
            $locked = PaymentRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->cancelled_at !== null) {
                return;
            }

            if ($locked->payments()->standing()->exists() || $locked->proofs()->where('status', ProofStatus::Waiting)->exists()) {
                throw new ProjectRefused(ProjectProblem::HasPayments);
            }

            $locked->update(['standing_for' => null, 'cancelled_at' => now(), 'cancelled_by' => $userId, 'cancel_reason' => $reason]);
            ProjectLog::record($locked->project, 'payment.request_cancelled', 'إلغاء مطالبة بدفعة', ['reference' => $locked->reference, 'reason' => $reason]);
        });
    }
}
