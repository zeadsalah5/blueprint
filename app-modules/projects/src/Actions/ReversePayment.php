<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\Payment;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Undoes a payment recorded by mistake. The row stays, with the reason, and what it covered is owed again. */
final class ReversePayment implements Action
{
    public function handle(Payment $payment, string $reason, ?int $userId): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new ProjectRefused(ProjectProblem::Empty);
        }

        DB::transaction(static function () use ($payment, $reason, $userId): void {
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->reversed_at !== null) {
                return;
            }

            $locked->update(['reversed_at' => now(), 'reversed_by' => $userId, 'reversal_reason' => $reason]);
            ProjectLog::record($locked->project, 'payment.reversed', 'إلغاء دفعة مسجلة', ['reference' => $locked->reference, 'amount' => $locked->amount, 'reason' => $reason]);
        });
    }
}
