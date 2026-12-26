<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Tests\Support as Messages;
use Finishing\Projects\Actions\AcceptPaymentProof;
use Finishing\Projects\Actions\ApproveChangeOrder;
use Finishing\Projects\Actions\CancelPaymentRequest;
use Finishing\Projects\Actions\IssuePaymentRequest;
use Finishing\Projects\Actions\LinkMilestone;
use Finishing\Projects\Actions\ProposeChangeOrder;
use Finishing\Projects\Actions\RecordPayment;
use Finishing\Projects\Actions\RejectPaymentProof;
use Finishing\Projects\Actions\RenderPaymentRequestPdf;
use Finishing\Projects\Actions\RenderReceiptPdf;
use Finishing\Projects\Actions\ReversePayment;
use Finishing\Projects\Actions\SendPaymentReminders;
use Finishing\Projects\Actions\SubmitPaymentProof;
use Finishing\Projects\Actions\SwitchPayments;
use Finishing\Projects\Actions\SyncPaymentMilestones;
use Finishing\Projects\Data\PaymentEntry;
use Finishing\Projects\Enums\MilestoneState;
use Finishing\Projects\Enums\MilestoneTrigger;
use Finishing\Projects\Enums\PaymentMethod;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Mail\ProofForFinance;
use Finishing\Projects\Models\Payment;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Models\PaymentReminder;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Settings\PaymentSettings;
use Finishing\Projects\Support\CustomerPayments;
use Finishing\Projects\Support\ProjectBalance;
use Finishing\Projects\Support\SpacedNumbers;
use Finishing\Projects\Tests\Support;
use Finishing\Sales\Models\Contract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Pennant\Feature;
use Spatie\Activitylog\Models\Activity;

use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(fn () => Support::fakes());

function moneyIn(int $amount, PaymentMethod $method = PaymentMethod::Transfer): PaymentEntry
{
    return new PaymentEntry($amount, $method, CarbonImmutable::now('Africa/Cairo'));
}

function asked(Project $project, int $which = 0): PaymentRequest
{
    return app(IssuePaymentRequest::class)->handle($project->paymentMilestones()->skip($which)->take(1)->firstOrFail(), null);
}

function payIn(PaymentRequest $request, int $amount, string $key): Payment
{
    return app(RecordPayment::class)->handle($request, moneyIn($amount), $key, null);
}

/** @return array<int, int> total, paid, due, overdue, remaining */
function balanceOf(Project $project): array
{
    $balance = ProjectBalance::of($project->refresh());

    return [$balance->total, $balance->paid, $balance->due, $balance->overdue, $balance->remaining()];
}

function openPayments(): void
{
    Feature::for(null)->activate([PanelFeature::ClientPortal->value, CustomerPayments::FEATURE]);
}

it('copies the contract\'s payments when it is signed, and once', function (): void {
    $project = Support::planned();
    $contract = Contract::query()->findOrFail($project->contract_id);
    app(SyncPaymentMilestones::class)->handle($project);

    $rows = $project->paymentMilestones()->get();
    expect($rows->pluck('amount')->all())->toBe($contract->payments->pluck('amount')->all())
        ->and($rows)->toHaveCount(3)
        ->and((int) $rows->sum('amount'))->toBe($contract->total)
        ->and($rows->every(fn (PaymentMilestone $row): bool => $row->state() === MilestoneState::Waiting))->toBeTrue();
});

it('adds approved extra work, ready to ask for and with no tax invented', function (): void {
    $project = Support::started();
    $before = balanceOf($project)[0];
    $order = app(ProposeChangeOrder::class)->handle($project, 'سقف معلق', 'سقف جبس', 750_050, 0, $project->manager_id);
    app(ApproveChangeOrder::class)->handle($order, Support::answer($project));

    $extra = $project->paymentMilestones()->where('is_extra', true)->sole();
    expect($extra->state())->toBe(MilestoneState::Ready)->and(balanceOf($project)[0])->toBe($before + 750_050);

    $request = app(IssuePaymentRequest::class)->handle($extra, null);
    expect([$request->tax_rate, $request->tax, $request->subtotal, $request->total])->toBe([null, 0, 750_050, 750_050]);
});

it('becomes ready when its phase is done, and asks for nothing by itself', function (): void {
    $project = Support::started();
    $other = Support::started();
    $milestone = $project->paymentMilestones()->firstOrFail();
    $phase = $project->phases()->firstOrFail();
    $link = app(LinkMilestone::class);
    $link->handle($milestone, MilestoneTrigger::Phase, $phase);
    expect($milestone->refresh()->state())->toBe(MilestoneState::Waiting);

    $phase->update(['progress' => 100]);
    expect($milestone->refresh()->state())->toBe(MilestoneState::Ready)
        ->and(PaymentRequest::query()->count())->toBe(0)
        ->and(fn () => $link->handle($milestone, MilestoneTrigger::Phase, $other->phases()->firstOrFail()))->toThrow(InvalidArgumentException::class);
});

it('asks once, splits out the tax to the piaster, and gives the days set', function (): void {
    travelTo(CarbonImmutable::parse('2026-05-10 22:30', 'UTC')); // Already the 11th in Cairo.
    $project = Support::planned();
    $contract = Contract::query()->findOrFail($project->contract_id);
    $first = asked($project);

    expect(asked($project)->id)->toBe($first->id)
        ->and($first->reference)->toMatch('/^PR-26-\d{5}$/')
        ->and($first->issued_on->toDateString())->toBe('2026-05-11')
        ->and($first->due_on->toDateString())->toBe('2026-05-18')
        ->and($first->tax_rate)->toBe($contract->version->tax_rate)
        ->and($first->subtotal + $first->tax)->toBe($first->total)
        ->and($first->tax)->toBe((int) round($first->total * $contract->version->tax_rate / (10_000 + $contract->version->tax_rate)))
        ->and($first->lines()->sole()->total)->toBe($first->total)
        ->and($first->buyer['name'])->toBe($project->customer->name)
        ->and(balanceOf($project))->toBe([$contract->total, 0, $first->total, 0, $contract->total]);
});

it('numbers a request by the year it was issued in, not the one it is due in', function (): void {
    travelTo(CarbonImmutable::parse('2026-12-28 10:00', 'Africa/Cairo'));
    $request = asked(Support::planned());

    expect($request->reference)->toStartWith('PR-26-')->and($request->due_on->toDateString())->toBe('2027-01-04');
});

it('keeps a balance equal to its rows through part payments and a reversal', function (): void {
    $project = Support::planned();
    $request = asked($project);
    [$total] = balanceOf($project);
    $owed = $request->total;

    $payment = payIn($request, 100_001, 'a');
    expect($payment->reference)->toMatch('/^RC-\d{2}-\d{5}$/')
        ->and(balanceOf($project))->toBe([$total, 100_001, $owed - 100_001, 0, $total - 100_001]);

    payIn($request, $owed - 100_001, 'b');
    expect(balanceOf($project))->toBe([$total, $owed, 0, 0, $total - $owed])
        ->and($request->milestone->refresh()->state())->toBe(MilestoneState::Paid);

    $reverse = app(ReversePayment::class);
    $reverse->handle($payment, 'اتسجلت على مشروع غلط', null);
    $reverse->handle($payment, 'مرة تانية', null);
    expect(balanceOf($project))->toBe([$total, $owed - 100_001, 100_001, 0, $total - $owed + 100_001])
        ->and($payment->refresh()->reversal_reason)->toBe('اتسجلت على مشروع غلط')
        ->and(projectProblem(fn () => $reverse->handle(payIn($request, 1, 'c'), ' ', null)))->toBe(ProjectProblem::Empty);
});

it('refuses more than is owed, a day that has not come, and the same entry twice', function (): void {
    $project = Support::planned();
    $request = asked($project);
    $first = payIn($request, 1_000, 'same');

    expect(payIn($request, 1_000, 'same')->id)->toBe($first->id)
        ->and(projectProblem(fn () => payIn($request, $request->total - 999, 'over')))->toBe(ProjectProblem::TooMuch)
        ->and(projectProblem(fn () => app(RecordPayment::class)->handle(
            $request, new PaymentEntry(1, PaymentMethod::Cash, CarbonImmutable::now('Africa/Cairo')->addDay()), 'early', null,
        )))->toBe(ProjectProblem::NotYet)
        ->and(fn () => payIn($request, 0, 'nothing'))->toThrow(InvalidArgumentException::class)
        ->and(Payment::query()->count())->toBe(1);
});

it('cancels a request only while nothing stands on it, and lets it be asked again', function (): void {
    $project = Support::planned();
    $request = asked($project);
    $cancel = app(CancelPaymentRequest::class);
    $payment = payIn($request, 500, 'a');
    expect(projectProblem(fn () => $cancel->handle($request, 'غلط', null)))->toBe(ProjectProblem::HasPayments);

    app(ReversePayment::class)->handle($payment, 'غلط', null);
    $cancel->handle($request, 'غلط', null);
    expect(balanceOf($project)[2])->toBe(0)
        ->and(projectProblem(fn () => payIn($request, 500, 'b')))->toBe(ProjectProblem::RequestClosed)
        ->and(asked($project)->id)->not->toBe($request->id);
});

it('never edits or deletes what was issued or received', function (): void {
    $project = Support::planned();
    $request = asked($project);
    $payment = payIn($request, 500, 'a');

    expect(fn () => $request->update(['total' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $request->delete())->toThrow(LogicException::class)
        ->and(fn () => $payment->update(['amount' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $payment->delete())->toThrow(LogicException::class)
        ->and(fn () => $request->lines()->sole()->update(['total' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $request->milestone->update(['amount' => 1]))->toThrow(LogicException::class);
});

it('moves no money for a picture until finance accepts it, and then once', function (): void {
    openPayments();
    $finance = Support::staff(StaffRole::Finance);
    $project = Support::planned();
    $request = asked($project);
    $proof = app(SubmitPaymentProof::class)->handle($request, $project->customer, Support::picture(), 'حولت النهارده');

    expect(balanceOf($project)[1])->toBe(0)
        ->and(Storage::disk('local')->allFiles('payment-proofs'))->toHaveCount(1)
        ->and(projectProblem(fn () => app(CancelPaymentRequest::class)->handle($request, 'غلط', null)))->toBe(ProjectProblem::HasPayments);
    Mail::assertQueued(ProofForFinance::class, fn ($mail): bool => $mail->hasTo($finance->email));

    $accept = app(AcceptPaymentProof::class);
    $first = $accept->handle($proof, moneyIn($request->total), $finance->id);
    $again = $accept->handle($proof, moneyIn($request->total), $finance->id);

    expect($again->id)->toBe($first->id)
        ->and(Payment::query()->count())->toBe(1)
        ->and($proof->refresh()->status)->toBe(ProofStatus::Accepted)
        ->and($request->refresh()->outstanding())->toBe(0)
        ->and(projectProblem(fn () => app(RejectPaymentProof::class)->handle($proof, 'لا', null)))->toBe(ProjectProblem::AlreadyReviewed);
    expect(Messages::mails(MessageKind::PaymentReceived))->toHaveCount(1);
});

it('turns a picture down with a reason, and takes another', function (): void {
    openPayments();
    $project = Support::planned();
    $request = asked($project);
    $submit = app(SubmitPaymentProof::class);
    $proof = $submit->handle($request, $project->customer, Support::picture());
    app(RejectPaymentProof::class)->handle($proof, 'المبلغ لم يصل', null);

    expect($proof->refresh()->rejection_reason)->toBe('المبلغ لم يصل')
        ->and(projectProblem(fn () => app(AcceptPaymentProof::class)->handle($proof, moneyIn(1), null)))->toBe(ProjectProblem::AlreadyReviewed);
    expect(Messages::mails(MessageKind::PaymentRejected))->toHaveCount(1);

    foreach (range(1, 3) as $time) {
        $submit->handle($request, $project->customer, Support::picture());
    }

    expect(projectProblem(fn () => $submit->handle($request, $project->customer, Support::picture())))->toBe(ProjectProblem::TooManyProofs)
        ->and(Storage::disk('local')->allFiles('payment-proofs'))->toHaveCount(4);
});

it('takes a picture only from whoever owes, and only a real one', function (): void {
    $project = Support::planned();
    $other = Support::planned();
    $request = asked($project);
    $submit = app(SubmitPaymentProof::class);
    $fake = tempnam(sys_get_temp_dir(), 'pay').'.jpg';
    file_put_contents($fake, '<?php echo 1;');

    expect(projectProblem(fn () => $submit->handle($request, $other->customer, Support::picture())))->toBe(ProjectProblem::NotYours)
        ->and(projectProblem(fn () => $submit->handle($request, $project->customer, $fake)))->toBe(ProjectProblem::Unreadable);

    payIn($request, $request->total, 'all');
    expect(projectProblem(fn () => $submit->handle($request->refresh(), $project->customer, Support::picture())))->toBe(ProjectProblem::RequestClosed)
        ->and(PaymentProof::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('payment-proofs'))->toBe([]);
});

it('writes to the customer only while they can open it', function (): void {
    $project = Support::planned();
    asked($project);
    expect(Messages::aboutProjects())->toBeEmpty();

    openPayments();
    $request = asked($project, 1);
    $mail = Messages::mail(MessageKind::PaymentRequested);
    expect($mail->hasTo((string) $project->customer->email))->toBeTrue()
        ->and($mail->render())->toContain($request->reference, __('portal.mail.pay.safety'));
    $mail->assertDontSeeInHtml(number_format(intdiv($request->total, 100)));
});

it('reminds on the day, three and seven days after, once each, and stops for a proof or a payment', function (): void {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.test', 'mail.from.address' => 'office@example.test']);
    openPayments();
    travelTo(CarbonImmutable::parse('2026-05-01 10:00', 'Africa/Cairo'));
    $project = Support::planned();
    $request = asked($project); // Due on the 8th.
    $remind = app(SendPaymentReminders::class);
    $on = function (string $day) use ($remind): int {
        travelTo(CarbonImmutable::parse($day.' 10:00', 'Africa/Cairo'));

        return $remind->handle();
    };

    expect($on('2026-05-07'))->toBe(0)
        ->and($on('2026-05-08'))->toBe(1)
        ->and(balanceOf($project)[3])->toBe(0)
        ->and($remind->handle())->toBe(0)
        ->and($on('2026-05-09'))->toBe(0)
        ->and(balanceOf($project)[3])->toBe($request->total)
        ->and($on('2026-05-12'))->toBe(1) // The 11th was missed.
        ->and($on('2026-05-12'))->toBe(0);

    $proof = app(SubmitPaymentProof::class)->handle($request, $project->customer, Support::picture());
    expect($on('2026-05-15'))->toBe(0);
    app(RejectPaymentProof::class)->handle($proof, 'لم يصل', null);
    expect($on('2026-05-16'))->toBe(1)
        ->and($on('2026-06-20'))->toBe(0)
        ->and(PaymentReminder::query()->pluck('step')->all())->toBe([0, 3, 7]);

    $second = asked($project, 1);
    payIn($second, $second->total, 'all');
    expect($on('2026-07-20'))->toBe(0);

    asked($project, 2);
    Feature::for(null)->deactivate(CustomerPayments::FEATURE);
    expect($on('2026-09-01'))->toBe(0);
});

it('opens to customers only with somewhere to send the money', function (): void {
    $switch = app(SwitchPayments::class);
    expect(projectProblem(fn () => $switch->handle(true)))->toBe(ProjectProblem::NoWayToPay);

    app(PaymentSettings::class)->fill(['instapay' => 'example@instapay'])->save();
    app(SwitchPayments::class)->handle(true);
    expect(CustomerPayments::isSwitchedOn())->toBeTrue()->and(CustomerPayments::areOpen())->toBeFalse();

    $entry = Activity::query()->where('event', 'payments.settings_changed')->sole();
    expect($entry->properties?->toArray())->toBe(['changed' => ['instapay']]);
});

it('keeps the groups of an account number in the order they are read', function (): void {
    expect((string) SpacedNumbers::html("حساب 0000 1111 2222\n<b> EG12 0001-0002"))
        ->toBe("حساب <span dir=\"ltr\">0000 1111 2222</span>\n&lt;b&gt; <span dir=\"ltr\">EG12 0001-0002</span>")
        ->and((string) SpacedNumbers::html('الدور 3 يوم الأحد'))->toBe('الدور 3 يوم الأحد');

    $request = asked(Support::planned());
    $page = view('pdf.payment-request', ['request' => $request, 'ways' => ['account_number' => '0000 1111 2222'], 'instructions' => null])->render();
    expect($page)->toContain('<span dir="ltr">0000 1111 2222</span>');
});

it('prints both papers, whatever happened to them since', function (): void {
    $project = Support::planned();
    $request = asked($project);
    $payment = payIn($request, 700, 'a');
    app(ReversePayment::class)->handle($payment, 'غلط', null);

    expect(app(RenderPaymentRequestPdf::class)->handle($request->refresh()))->toStartWith('%PDF')
        ->and(app(RenderReceiptPdf::class)->handle($payment->refresh()))->toStartWith('%PDF');

    $page = view('pdf.payment-request', ['request' => $request, 'ways' => [], 'instructions' => null])->render();
    expect($page)->toContain(__('paper.request.notInvoice', [], app()->getLocale()));
});
