<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Contracts\StaffAlerts;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Projects\Enums\PaymentNews;
use Finishing\Projects\Events\PaymentChanged;
use Finishing\Projects\Filament\Pages\DuesPage;
use Finishing\Projects\Mail\ProofForFinance;
use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Support\CustomerPayments;
use Finishing\Projects\Support\PaymentMessage;
use Illuminate\Support\Facades\Mail;

/** To the customer only while they can open what the email is about. */
final class MailPaymentNews
{
    public function __construct(
        private readonly CustomerMessages $messages,
        private readonly StaffAlerts $alerts,
    ) {}

    public function handle(PaymentChanged $event): void
    {
        if ($event->news === PaymentNews::ProofSent) {
            $this->tellFinance($event->subjectId);

            return;
        }

        $request = PaymentRequest::query()->with('project')->find($event->requestId);

        if ($request === null || ! CustomerPayments::areOpen()) {
            return;
        }

        $this->messages->send(PaymentMessage::about(match ($event->news) {
            PaymentNews::Requested => MessageKind::PaymentRequested,
            PaymentNews::Received => MessageKind::PaymentReceived,
            PaymentNews::ProofRejected => MessageKind::PaymentRejected,
        }, $request));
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

        $this->alerts->tell($people, 'صورة تحويل محتاجة مراجعة', $proof->request->reference, DuesPage::getUrl(panel: 'admin'));
    }
}
