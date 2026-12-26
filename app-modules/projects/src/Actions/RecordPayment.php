<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Data\PaymentEntry;
use Finishing\Projects\Enums\PaymentNews;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Events\PaymentChanged;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\Payment;
use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Records money that arrived for a request, in part or in full, and never more than is owed. */
final class RecordPayment implements Action
{
    /** @param string $key The same for every try at the same entry, so it is recorded once. */
    public function handle(PaymentRequest $request, PaymentEntry $entry, string $key, ?int $userId, ?PaymentProof $proof = null): Payment
    {
        if ($entry->amount < 1) {
            throw new InvalidArgumentException('A payment is more than nothing.');
        }

        return DB::transaction(static function () use ($request, $entry, $key, $userId, $proof): Payment {
            // Locked, so two people recording at once cannot both fit in what is left.
            $locked = PaymentRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $existing = Payment::query()->where('entry_key', $key)->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($locked->cancelled_at !== null) {
                throw new ProjectRefused(ProjectProblem::RequestClosed);
            }

            if ($entry->paidOn->toDateString() > now('Africa/Cairo')->toDateString()) {
                throw new ProjectRefused(ProjectProblem::NotYet);
            }

            if ($entry->amount > $locked->outstanding()) {
                throw new ProjectRefused(ProjectProblem::TooMuch);
            }

            $payment = Payment::query()->create([
                'reference' => Str::random(20),
                'project_id' => $locked->project_id,
                'payment_request_id' => $locked->id,
                'entry_key' => $key,
                'payment_proof_id' => $proof?->id,
                'amount' => $entry->amount,
                'method' => $entry->method,
                'paid_on' => $entry->paidOn->toDateString(),
                'bank_reference' => $entry->bankReference,
                'note' => $entry->note,
                'recorded_by' => $userId,
            ]);
            $payment->update(['reference' => sprintf('RC-%s-%05d', now('Africa/Cairo')->format('y'), $payment->id)]);

            ProjectLog::record($locked->project, 'payment.received', 'تسجيل دفعة مستلمة', [
                'reference' => $payment->reference, 'request' => $locked->reference, 'amount' => $payment->amount, 'method' => $payment->method->value,
            ]);
            Event::dispatch(new PaymentChanged(PaymentNews::Received, $locked->id, $payment->reference, $payment->id));

            return $payment;
        });
    }
}
