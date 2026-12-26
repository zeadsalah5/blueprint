<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Support\MailReadiness;
use Finishing\Projects\Mail\PaymentNotice;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Support\CustomerPayments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Reminds customers on the day a payment is due, and three and seven days after.
 *
 * One email a step. A missed morning is caught up with the latest step only,
 * and nobody is chased while finance has their proof to look at.
 */
final class SendPaymentReminders implements Action
{
    public const array STEPS = [0, 3, 7];

    public function __construct(private readonly MailReadiness $mail) {}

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
            DB::transaction(static function () use ($request, $step, $email): void {
                $request->reminders()->create(['step' => $step]);
                Mail::to($email)->locale('ar')->queue((new PaymentNotice($request, $step === 0 ? 'due' : 'overdue'))->afterCommit());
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
