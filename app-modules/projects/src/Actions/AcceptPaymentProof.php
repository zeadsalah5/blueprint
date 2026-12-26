<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Data\PaymentEntry;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\Payment;
use Finishing\Projects\Models\PaymentProof;
use Illuminate\Support\Facades\DB;

/** Finance found the money in the account: the proof becomes a payment. Accepting twice records it once. */
final class AcceptPaymentProof implements Action
{
    public function __construct(private readonly RecordPayment $record) {}

    /** @param PaymentEntry $entry What arrived, which may differ from what the picture says. */
    public function handle(PaymentProof $proof, PaymentEntry $entry, ?int $userId): Payment
    {
        return DB::transaction(function () use ($proof, $entry, $userId): Payment {
            $locked = PaymentProof::query()->whereKey($proof->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === ProofStatus::Rejected) {
                throw new ProjectRefused(ProjectProblem::AlreadyReviewed);
            }

            $payment = $this->record->handle($locked->request, $entry, $locked->ulid, $userId, $locked);

            if ($locked->status === ProofStatus::Waiting) {
                $locked->update(['status' => ProofStatus::Accepted, 'reviewed_by' => $userId, 'reviewed_at' => now()]);
            }

            return $payment;
        });
    }
}
