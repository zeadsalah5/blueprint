<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Projects\Actions\IssuePaymentRequest;
use Finishing\Projects\Actions\LinkMilestone;
use Finishing\Projects\Actions\RecordPayment;
use Finishing\Projects\Actions\SubmitPaymentProof;
use Finishing\Projects\Data\PaymentEntry;
use Finishing\Projects\Enums\MilestoneTrigger;
use Finishing\Projects\Enums\PaymentMethod;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Filament\Dues\OwedWidget;
use Finishing\Projects\Filament\Dues\ProofsWidget;
use Finishing\Projects\Filament\Dues\ReadyWidget;
use Finishing\Projects\Filament\Pages\PaymentSettingsPage;
use Finishing\Projects\Filament\RelationManagers\PaymentMilestonesRelationManager;
use Finishing\Projects\Filament\RelationManagers\PaymentsRelationManager;
use Finishing\Projects\Filament\Resources\Pages\ViewProject;
use Finishing\Projects\Livewire\PortalPayments;
use Finishing\Projects\Models\Payment;
use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Settings\PaymentSettings;
use Finishing\Projects\Support\CustomerPayments;
use Finishing\Projects\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Pennant\Feature;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Support::fakes();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

/**
 * @param  class-string<Component>  $tab
 * @return Testable<Component>
 */
function paymentTab(string $tab, Project $project): Testable
{
    return Livewire::test($tab, ['ownerRecord' => $project, 'pageClass' => ViewProject::class]);
}

function issuedFirst(Project $project): PaymentRequest
{
    return app(IssuePaymentRequest::class)->handle($project->paymentMilestones()->firstOrFail(), null);
}

function customerPayments(): void
{
    Feature::for(null)->activate([PanelFeature::ClientPortal->value, CustomerPayments::FEATURE]);
}

it('lets finance tie, ask, record and take back from the project', function (): void {
    $project = Support::started();
    $milestone = $project->paymentMilestones()->firstOrFail();
    $phase = $project->phases()->firstOrFail();
    actingAs(Support::staff(StaffRole::Finance));
    $tab = paymentTab(PaymentMilestonesRelationManager::class, $project);

    $tab->callTableAction('link', $milestone, ['trigger' => 'phase', 'phase' => $phase->id])->assertHasNoTableActionErrors();
    expect($milestone->refresh()->project_phase_id)->toBe($phase->id);

    $tab->callTableAction('issue', $milestone);
    $request = PaymentRequest::query()->sole();

    $tab->callTableAction('record', $milestone, ['amount' => '1000.50', 'method' => 'cash'])->assertHasNoTableActionErrors();
    $payment = Payment::query()->sole();
    expect([$payment->amount, $payment->method, $request->refresh()->outstanding()])->toBe([100_050, PaymentMethod::Cash, $request->total - 100_050]);
    $tab->callTableAction('pdf', $milestone)->assertFileDownloaded(strtolower($request->reference).'.pdf');

    $receipts = paymentTab(PaymentsRelationManager::class, $project);
    $receipts->callTableAction('receipt', $payment)->assertFileDownloaded(strtolower($payment->reference).'.pdf');
    $receipts->callTableAction('reverse', $payment, ['reason' => 'غلط'])->assertHasNoTableActionErrors();
    expect($payment->refresh()->reversed_at)->not->toBeNull();

    $tab->callTableAction('cancel', $milestone, ['reason' => 'غلط'])->assertHasNoTableActionErrors();
    expect($request->refresh()->cancelled_at)->not->toBeNull();
});

it('shows the money to whoever runs or sells the project, and lets them touch none of it', function (StaffRole $role): void {
    $project = Support::started();
    $milestones = $project->paymentMilestones()->get();
    $request = issuedFirst($project);
    $payment = app(RecordPayment::class)->handle($request, new PaymentEntry(500, PaymentMethod::Cash, now('Africa/Cairo')), 'a', null);
    $proof = app(SubmitPaymentProof::class)->handle($request, $project->customer, Support::picture());
    actingAs($role === StaffRole::ProjectManager ? Support::manager($project) : Support::staff($role));

    paymentTab(PaymentMilestonesRelationManager::class, $project)->assertCanSeeTableRecords($milestones)
        ->assertTableActionHidden('record', $milestones[0])->assertTableActionHidden('cancel', $milestones[0])
        ->assertTableActionHidden('issue', $milestones[1])->assertTableActionHidden('link', $milestones[1]);
    paymentTab(PaymentsRelationManager::class, $project)->assertTableActionHidden('reverse', $payment);

    get('/admin/dues')->assertForbidden();
    get($proof->url())->assertNotFound();
})->with([StaffRole::ProjectManager, StaffRole::SalesManager]);

it('gives finance one page with what is waiting for them', function (): void {
    $project = Support::started();
    [$first, $second, $third] = $project->paymentMilestones()->get()->all();
    app(LinkMilestone::class)->handle($second, MilestoneTrigger::AtOnce);
    $request = issuedFirst($project);
    $accepted = app(SubmitPaymentProof::class)->handle($request, $project->customer, Support::picture());
    $refused = app(SubmitPaymentProof::class)->handle($request, $project->customer, Support::picture());
    actingAs(Support::staff(StaffRole::Finance));

    get('/admin/dues')->assertOk();
    get($accepted->url())->assertOk()->assertHeader('Content-Type', 'image/webp');
    Livewire::test(ReadyWidget::class)->assertCanSeeTableRecords([$second])->assertCanNotSeeTableRecords([$first, $third]);
    $owed = Livewire::test(OwedWidget::class)->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second, $third]);

    $proofs = Livewire::test(ProofsWidget::class)->assertCanSeeTableRecords([$accepted, $refused]);
    $proofs->callTableAction('reject', $refused, ['reason' => 'مكررة'])->assertHasNoTableActionErrors();
    $proofs->callTableAction('accept', $accepted)->assertHasNoTableActionErrors();

    expect($refused->refresh()->status)->toBe(ProofStatus::Rejected)
        ->and($request->refresh()->outstanding())->toBe(0);
    $owed->call('$refresh')->assertCanNotSeeTableRecords([$first]);
});

it('lets the administrators set where money goes, and not open without it', function (): void {
    actingAs(Support::staff(StaffRole::Finance));
    get('/admin/payment-settings')->assertForbidden();
    actingAs(Support::staff(StaffRole::Admin));

    Livewire::test(PaymentSettingsPage::class)->fillForm(['is_open' => true])->call('save')->assertNotified(__('portal.problem.no_way_to_pay'));
    expect(CustomerPayments::isSwitchedOn())->toBeFalse();

    Livewire::test(PaymentSettingsPage::class)->fillForm(['is_open' => true, 'due_days' => 10, 'instapay' => ' example@instapay '])
        ->call('save')->assertHasNoFormErrors();
    app()->forgetInstance(PaymentSettings::class);
    expect(CustomerPayments::isSwitchedOn())->toBeTrue()
        ->and(app(PaymentSettings::class)->instapay)->toBe('example@instapay')
        ->and(app(PaymentSettings::class)->due_days)->toBe(10);
});

it('shows a customer nothing of it while it is switched off', function (): void {
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    $project = Support::started();
    $request = issuedFirst($project);
    $proof = app(SubmitPaymentProof::class)->handle($request, $project->customer, Support::picture());
    actingAs($project->customer, 'customer');

    get('/portal/projects/'.$project->ulid)->assertOk()->assertDontSee('id="payments"', false)->assertDontSee($request->reference);
    get("/portal/projects/{$project->ulid}/request/{$request->ulid}.pdf")->assertNotFound();
    get($proof->url())->assertNotFound();
});

it('takes a customer from what is due to a picture sent and a receipt', function (): void {
    customerPayments();
    app(PaymentSettings::class)->fill(['instapay' => 'example@instapay'])->save();
    $project = Support::started();
    $request = issuedFirst($project);
    actingAs($project->customer, 'customer');

    get('/portal/projects/'.$project->ulid)->assertOk()->assertSee('id="payments"', false)->assertSee('example@instapay');
    get("/portal/projects/{$project->ulid}/request/{$request->ulid}.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $page = Livewire::test(PortalPayments::class, ['project' => $project]);
    $page->call('choose', $request->ulid)->call('send')->assertHasErrors('picture');
    $page->set('picture', UploadedFile::fake()->image('transfer.png', 300, 500))->set('note', 'من حساب أخويا')->call('send')
        ->assertHasNoErrors()->assertSee(__('portal.pay.reviewing'));

    $proof = PaymentProof::query()->sole();
    expect([$proof->status, $proof->note, $proof->customer_id])->toBe([ProofStatus::Waiting, 'من حساب أخويا', $project->customer_id]);
    get($proof->url())->assertOk();

    $payment = app(RecordPayment::class)->handle($request, new PaymentEntry($request->total, PaymentMethod::Transfer, now('Africa/Cairo')), 'a', null);
    $page->call('$refresh')->assertSee(__('portal.pay.receipts'));
    get("/portal/projects/{$project->ulid}/receipt/{$payment->ulid}.pdf")->assertOk();
});

it('keeps one customer\'s papers and pictures from another', function (): void {
    customerPayments();
    $mine = Support::started();
    $theirs = Support::started();
    $request = issuedFirst($theirs);
    issuedFirst($mine);
    $payment = app(RecordPayment::class)->handle($request, new PaymentEntry(500, PaymentMethod::Cash, now('Africa/Cairo')), 'a', null);
    $proof = app(SubmitPaymentProof::class)->handle($request, $theirs->customer, Support::picture());

    get($proof->url())->assertNotFound();
    actingAs($mine->customer, 'customer');

    foreach ([$mine, $theirs] as $project) {
        get("/portal/projects/{$project->ulid}/request/{$request->ulid}.pdf")->assertNotFound();
        get("/portal/projects/{$project->ulid}/receipt/{$payment->ulid}.pdf")->assertNotFound();
    }

    get($proof->url())->assertNotFound();
    Livewire::test(PortalPayments::class, ['project' => $mine])->call('choose', $request->ulid)
        ->set('picture', UploadedFile::fake()->image('p.png', 30, 50))->call('send')->assertNotFound();
    Livewire::test(PortalPayments::class, ['project' => $theirs])->assertNotFound();
    expect(PaymentProof::query()->count())->toBe(1);
});

it('empties, and does not break, in a tab left open while it is switched off', function (): void {
    customerPayments();
    $project = Support::started();
    issuedFirst($project);
    actingAs($project->customer, 'customer');
    $page = Livewire::test(PortalPayments::class, ['project' => $project])->assertSee('id="payments"', false);

    Feature::for(null)->deactivate(CustomerPayments::FEATURE);
    $page->call('$refresh')->assertOk()->assertDontSee('id="payments"', false);
});
