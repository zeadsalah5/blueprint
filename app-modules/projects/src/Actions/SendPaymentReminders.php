<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Support\MailReadiness;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Support\CustomerPayments;
use Finishing\Projects\Support\PaymentMessage;
use Illuminate\Support\Facades\DB;

/**
 * Reminds customers on the day a payment is due, and three and seven days after.
 *
 * One email a step. A missed morning is caught up with the latest step only,
 * and nobody is chased while finance has their proof to look at.
 */
final class SendPaymentReminders implements Action
{
    public const array STEPS = [0, 3, 7];

    public function __construct(
        private readonly MailReadiness $mail,
        private readonly CustomerMessages $messages,
    ) {}

    public function handle(): int
    {
        if (! CustomerPayments::areOpen() || ! $this->mail->isReady()) {
            return 0;
        }

        $today = now('Africa/Cairo')->startOfDay();
        $due = PaymentRequest::query()->unpaid()->where('due_on', '<=', $today->toDateString())
            ->with(['project.customer', 'proofs', 'reminders', 'payments'])->get();
        $sent = 0;

        foreach ($due as $request) {
            $email = $request->project->customer->email;
            $late = (int) $request->due_on->shiftTimezone('Africa/Cairo')->diffInDays($today);
            $step = self::latestStep($late);

            if (blank($email) || $request->hasProofWaiting() || $request->reminders->contains(static fn ($sent): bool => $sent->step >= $step)) {
                continue;
            }

            // Written down first. A mail that fails is the queue's to try again, not tomorrow's.
            DB::transaction(function () use ($request, $step): void {
                $request->reminders()->create(['step' => $step]);
                $this->messages->send(PaymentMessage::about($step === 0 ? MessageKind::PaymentDue : MessageKind::PaymentOverdue, $request));
            });
            $sent++;
        }

        return $sent;
    }

    private static function latestStep(int $late): int
    {
        $latest = 0;

        foreach (self::STEPS as $step) {
            $latest = $step <= $late ? $step : $latest;
        }

        return $latest;
    }
}
