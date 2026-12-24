<?php

declare(strict_types=1);

use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Sales\Actions\AcceptQuotation;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Filament\Resources\ContractResource;
use Finishing\Sales\Filament\Resources\Pages\ListContracts;
use Finishing\Sales\Filament\Resources\Pages\ViewContract;
use Finishing\Sales\Livewire\ContractPage;
use Finishing\Sales\Livewire\QuotationPage;
use Finishing\Sales\Mail\SignatureCodeMail;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Support\QuotationLink;
use Finishing\Sales\Support\QuotationVisibility;
use Finishing\Sales\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Pennant\Feature;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    Mail::fake();
    Storage::fake('local');

    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

function agreed(?Lead $lead = null): Contract
{
    $version = Support::sent($lead)->sentVersion() ?? throw new RuntimeException;
    app(AcceptQuotation::class)->handle($version, []);

    return Contract::query()->where('quotation_version_id', $version->id)->sole();
}

function employee(StaffRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

it('takes the customer from the offer to its contract, on the same link', function (): void {
    $version = Support::sent()->sentVersion() ?? throw new RuntimeException;
    $link = QuotationLink::for($version->quotation);

    Livewire::test(QuotationPage::class, ['version' => $version])->call('accept')->assertHasNoErrors()->assertRedirect($link);

    $contract = Contract::query()->sole();
    get($link)->assertOk()
        ->assertSee($contract->reference)
        ->assertSee('data-sign-pad', false)
        ->assertSee('c•••@example.test')
        ->assertDontSee('client@example.test')
        ->assertSee('noindex', false);
});

it('is signed on the page', function (): void {
    $contract = agreed();

    $page = Livewire::test(ContractPage::class, ['contract' => $contract])
        ->call('sendCode')->assertHasErrors(['agreed', 'drawing']);
    Mail::assertNothingSent();

    $page->set('agreed', true)->set('drawing', Support::drawing())->call('sendCode')->assertHasNoErrors()->assertSet('codeSent', true)
        ->set('code', '12')->call('sign')->assertHasErrors('code');

    $code = Mail::sent(SignatureCodeMail::class)->last()->code;
    $page->set('code', $code)->call('sign')->assertHasNoErrors()->assertSee(__('contract.signedT'));

    expect($contract->refresh()->status)->toBe(ContractStatus::Signed);
    $page->call('download')->assertFileDownloaded(strtolower($contract->reference).'.pdf');
    get(QuotationLink::for($contract->quotation))->assertOk()->assertSee(__('contract.signedT'))->assertDontSee('data-sign-pad', false);
});

it('will not let the browser name another contract', function (): void {
    Livewire::test(ContractPage::class, ['contract' => agreed()])->set('contractId', 99);
})->throws(Exception::class);

it('closes with the feature', function (): void {
    $contract = agreed();
    Feature::for(null)->deactivate(QuotationVisibility::FEATURE);

    get(QuotationLink::for($contract->quotation))->assertNotFound();
});

it('shows an agent their own contracts only', function (): void {
    [$mine, $theirs] = [employee(StaffRole::SalesAgent), employee(StaffRole::SalesAgent)];
    $lead = Lead::factory()->status(LeadStatus::VisitBooked)->create();
    $lead->update(['assigned_to' => $mine->id]);
    $contract = agreed($lead);

    actingAs($mine);
    Livewire::test(ListContracts::class)->assertCanSeeTableRecords([$contract]);
    get(ContractResource::getUrl('view', ['record' => $contract], panel: 'admin'))->assertOk();

    // The panel ties a session to one password.
    session()->flush();
    actingAs($theirs);
    Livewire::test(ListContracts::class)->assertCanNotSeeTableRecords([$contract]);
    get(ContractResource::getUrl('view', ['record' => $contract], panel: 'admin'))->assertNotFound();
});

it('is read only for finance and projects, and closed to the rest', function (): void {
    $contract = agreed();
    $url = ContractResource::getUrl('view', ['record' => $contract], panel: 'admin');

    foreach ([StaffRole::Finance, StaffRole::ProjectManager] as $role) {
        $user = employee($role);
        session()->flush();
        actingAs($user);
        get($url)->assertOk()->assertSee($contract->reference);
        get(ProjectResource::getUrl(panel: 'admin'))->assertOk();
        expect($user->can('update', $contract))->toBeFalse()->and($user->can('delete', $contract))->toBeFalse();
    }

    session()->flush();
    actingAs(employee(StaffRole::ContentEditor));
    get($url)->assertNotFound();
    get(ContractResource::getUrl(panel: 'admin'))->assertForbidden();
});

it('downloads from the panel', function (): void {
    $contract = agreed();
    actingAs(employee(StaffRole::SalesManager));

    Livewire::test(ViewContract::class, ['record' => $contract->ulid])
        ->callAction('pdf')->assertFileDownloaded(strtolower($contract->reference).'.pdf');
});
