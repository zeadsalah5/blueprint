<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\PaymentNews;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Events\PaymentChanged;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** Turns a proof down, with the reason the customer reads. */
final class RejectPaymentProof implements Action
{
    public function handle(PaymentProof $proof, string $reason, ?int $userId): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new ProjectRefused(ProjectProblem::Empty);
        }

        DB::transaction(static function () use ($proof, $reason, $userId): void {
            $locked = PaymentProof::query()->whereKey($proof->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ProofStatus::Waiting) {
                throw new ProjectRefused(ProjectProblem::AlreadyReviewed);
            }

            $locked->update(['status' => ProofStatus::Rejected, 'reviewed_by' => $userId, 'reviewed_at' => now(), 'rejection_reason' => $reason]);

            $request = $locked->request;
            ProjectLog::record($locked->project, 'payment.proof_rejected', 'رفض صورة تحويل', ['request' => $request->reference, 'reason' => $reason]);
            Event::dispatch(new PaymentChanged(PaymentNews::ProofRejected, $request->id, $request->reference, $locked->id));
        });
    }
}
