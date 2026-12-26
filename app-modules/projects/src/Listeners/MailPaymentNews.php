<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Enums\PaymentNews;
use Finishing\Projects\Events\PaymentChanged;
use Finishing\Projects\Mail\PaymentNotice;
use Finishing\Projects\Mail\ProofForFinance;
use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Support\CustomerPayments;
use Illuminate\Support\Facades\Mail;

/** To the customer only while they can open what the email is about. */
final class MailPaymentNews
{
    public function handle(PaymentChanged $event): void
    {
        if ($event->news === PaymentNews::ProofSent) {
            $this->tellFinance($event->subjectId);

            return;
        }

        $request = PaymentRequest::query()->with('project')->find($event->requestId);
        $email = $request?->project->customer->email;

        if ($request === null || blank($email) || ! CustomerPayments::areOpen()) {
            return;
        }

        $kind = match ($event->news) {
            PaymentNews::Requested => 'requested',
            PaymentNews::Received => 'received',
            PaymentNews::ProofRejected => 'rejected',
        };

        Mail::to($email)->locale('ar')->queue((new PaymentNotice($request, $kind))->afterCommit());
    }

    /** Whoever does the accounts, or the administrators where nobody has that role yet. */
    private function tellFinance(int $proofId): void
    {
        $proof = PaymentProof::query()->findOrFail($proofId);
        $people = User::query()->where('is_active', true)->whereHas('roles', static fn ($roles) => $roles->where('name', StaffRole::Finance->value))->get();

        if ($people->isEmpty()) {
            $people = User::query()->where('is_active', true)
                ->whereHas('roles', static fn ($roles) => $roles->whereIn('name', [StaffRole::SuperAdmin->value, StaffRole::Admin->value]))->get();
        }

        foreach ($people as $person) {
            Mail::to($person->email)->locale('ar')->queue((new ProofForFinance($proof))->afterCommit());
        }
    }
}
