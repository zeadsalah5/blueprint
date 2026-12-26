<?php

declare(strict_types=1);

use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\User;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Tests\Support as Messages;
use Finishing\Projects\Models\Project;
use Finishing\Sales\Actions\AcceptQuotation;
use Finishing\Sales\Actions\ArchiveContract;
use Finishing\Sales\Actions\ReviseQuotation;
use Finishing\Sales\Actions\SendQuotation;
use Finishing\Sales\Actions\SendSignatureCode;
use Finishing\Sales\Actions\SignContract;
use Finishing\Sales\Data\SignatureInput;
use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Enums\QuotationStatus;
use Finishing\Sales\Events\ContractSigned;
use Finishing\Sales\Exceptions\ContractRefused;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Mail\ContractSignedForAgent;
use Finishing\Sales\Mail\SignatureCodeMail;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\ContractSignature;
use Finishing\Sales\Settings\SalesSettings;
use Finishing\Sales\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\travel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    Mail::fake();
    Storage::fake('local');

    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

function issued(?Lead $lead = null): Contract
{
    $version = Support::sent($lead)->sentVersion() ?? throw new RuntimeException;
    app(AcceptQuotation::class)->handle($version, []);

    return Contract::query()->where('quotation_version_id', $version->id)->sole();
}

/** Asks for a code and reads it from the email. */
function mailedCode(Contract $contract): string
{
    app(SendSignatureCode::class)->handle($contract);

    return Mail::sent(SignatureCodeMail::class)->last()->code;
}

function signing(Contract $contract, string $code, ?string $drawing = null, ?string $fingerprint = null): Contract
{
    return app(SignContract::class)->handle($contract, new SignatureInput(
        name: 'منى أحمد',
        drawing: $drawing ?? Support::drawing(),
        code: $code,
        fingerprint: $fingerprint ?? $contract->fingerprint,
        ip: '192.0.2.7',
        userAgent: 'Test Browser',
    ));
}

function contractProblem(callable $act): ?ContractProblem
{
    try {
        $act();
    } catch (ContractRefused $refused) {
        return $refused->problem;
    }

    return null;
}

it('writes the contract when the offer is accepted, with payments that add up', function (): void {
    $contract = issued();

    // 20.5 x 300 + 4,000 = 10,150 EGP.
    expect($contract->total)->toBe(1_015_000)
        ->and($contract->status)->toBe(ContractStatus::AwaitingSignature)
        ->and($contract->reference)->toMatch('/^C-\d{2}-\d{5}$/')
        ->and($contract->body)->toContain($contract->reference)->toContain($contract->customer_name)
        ->and($contract->body)->not->toContain('{')
        ->and($contract->milestones->sum('amount'))->toBe(1_015_000)
        ->and($contract->quotation->lead_id)->not->toBeNull()
        ->and(Customer::query()->count())->toBe(0)
        ->and(Project::query()->count())->toBe(0);
});

it('takes no acceptance while there is no contract to sign', function (): void {
    $version = Support::sent()->sentVersion() ?? throw new RuntimeException;
    app(SalesSettings::class)->fill(['contract_body' => ''])->save();

    expect(contractProblem(fn () => app(AcceptQuotation::class)->handle($version, [])))->toBe(ContractProblem::NotReady)
        ->and($version->quotation->refresh()->status)->toBe(QuotationStatus::Sent)
        ->and($version->fresh()?->response)->toBeNull();
});

it('signs, wins the lead, and opens the customer and the project together', function (): void {
    $lead = Lead::factory()->status(LeadStatus::VisitBooked)->create();
    $agent = User::factory()->create();
    $lead->update(['assigned_to' => $agent->id]);
    $contract = issued($lead);

    signing($contract, mailedCode($contract));
    $contract->refresh();
    $signature = $contract->signature;
    $customer = Customer::query()->sole();
    $project = Project::query()->sole();

    expect($contract->status)->toBe(ContractStatus::Signed)
        ->and($lead->refresh()->status)->toBe(LeadStatus::Won)
        ->and($customer->phone)->toBe($lead->phone)
        ->and($customer->email)->toBe('client@example.test')
        ->and($contract->customer_id)->toBe($customer->id)
        ->and($project->customer_id)->toBe($customer->id)
        ->and($project->contract_id)->toBe($contract->id)
        ->and($project->area_id)->toBe($lead->area_id)
        ->and($project->value)->toBe(1_015_000)
        ->and($signature?->name)->toBe('منى أحمد')
        ->and($signature?->ip)->toBe('192.0.2.7')
        ->and($signature?->user_agent)->toBe('Test Browser')
        ->and($signature?->fingerprint)->toBe($contract->fingerprint);

    Storage::disk('local')->assertExists($signature->image_path ?? '');
    Mail::assertQueued(ContractSignedForAgent::class, fn (ContractSignedForAgent $mail): bool => $mail->hasTo($agent->email));
});

it('cannot be signed twice', function (): void {
    $contract = issued();
    $code = mailedCode($contract);
    // Two tabs, each holding the contract as it was before.
    $other = Contract::query()->findOrFail($contract->id);

    signing($contract, $code);

    expect(contractProblem(fn () => signing($other, $code)))->toBe(ContractProblem::NotOpen)
        ->and(ContractSignature::query()->count())->toBe(1)
        ->and(Customer::query()->count())->toBe(1)
        ->and(Project::query()->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles('contracts'))->each->not->toBeEmpty();
});

it('takes everything back when the project cannot be opened', function (): void {
    $lead = Lead::factory()->status(LeadStatus::VisitBooked)->create();
    $contract = issued($lead);
    $code = mailedCode($contract);
    Event::listen(ContractSigned::class, fn () => throw new DomainException('no project'));

    expect(fn () => signing($contract, $code))->toThrow(DomainException::class);

    expect($contract->refresh()->status)->toBe(ContractStatus::AwaitingSignature)
        ->and($lead->refresh()->status)->toBe(LeadStatus::Quoted)
        ->and(ContractSignature::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0)
        ->and(Project::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('contracts'))->toBe([]);

    expect(Messages::mails(MessageKind::ContractSigned))->toBeEmpty();
});

it('stores the code hashed, and mails it to the address on the contract only', function (): void {
    $contract = issued();
    $code = mailedCode($contract);

    expect($code)->toMatch('/^\d{6}$/')
        ->and($contract->codes()->sole()->code_hash)->not->toContain($code);

    Mail::assertSent(SignatureCodeMail::class, 1);
    Mail::assertSent(SignatureCodeMail::class, fn (SignatureCodeMail $mail): bool => $mail->hasTo('client@example.test')
        && ! str_contains($mail->envelope()->subject ?? '', $code));
});

it('refuses a wrong code, and closes it after five tries', function (): void {
    $contract = issued();
    $code = mailedCode($contract);
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $try) {
        expect(contractProblem(fn () => signing($contract, $wrong)))->toBe(ContractProblem::CodeWrong);
    }

    expect(contractProblem(fn () => signing($contract, $code)))->toBe(ContractProblem::CodeDead)
        ->and($contract->refresh()->status)->toBe(ContractStatus::AwaitingSignature);
});

it('refuses a code that is old, replaced or never asked for', function (): void {
    $contract = issued();
    expect(contractProblem(fn () => signing($contract, '123456')))->toBe(ContractProblem::CodeDead);

    $first = mailedCode($contract);
    travel(2)->minutes();
    $second = mailedCode($contract);

    if ($first !== $second) {
        expect(contractProblem(fn () => signing($contract, $first)))->toBe(ContractProblem::CodeWrong);
    }

    travel(11)->minutes();
    expect(contractProblem(fn () => signing($contract, $second)))->toBe(ContractProblem::CodeDead);
});

it('limits how often a code is sent', function (): void {
    $contract = issued();
    mailedCode($contract);

    expect(contractProblem(fn () => mailedCode($contract)))->toBe(ContractProblem::CodeTooSoon);

    foreach (range(2, 5) as $ask) {
        travel(2)->minutes();
        mailedCode($contract);
    }

    travel(2)->minutes();
    expect(contractProblem(fn () => mailedCode($contract)))->toBe(ContractProblem::CodeTooMany);
});

it('needs a name and a real drawing', function (): void {
    $contract = issued();
    $code = mailedCode($contract);

    foreach ([Support::drawing(blank: true), 'data:image/png;base64,'.base64_encode('<svg onload="x">'), 'https://example.test/a.png', ''] as $drawing) {
        expect(contractProblem(fn () => signing($contract, $code, $drawing)))->toBe(ContractProblem::DrawingMissing);
    }

    expect(contractProblem(fn () => app(SignContract::class)->handle($contract, new SignatureInput(' ', Support::drawing(), $code, $contract->fingerprint))))
        ->toBe(ContractProblem::NameMissing)
        // None of that cost the customer a try.
        ->and($contract->codes()->sole()->attempts)->toBe(0);
});

it('stops when the contract is not the one that was read', function (): void {
    $contract = issued();
    expect(contractProblem(fn () => signing($contract, mailedCode($contract), fingerprint: str_repeat('0', 64))))->toBe(ContractProblem::Changed);

    // Changed behind the application's back.
    DB::table('contract_milestones')->where('contract_id', $contract->id)->where('sort', 0)->increment('amount');
    travel(2)->minutes();

    expect(contractProblem(fn () => signing($contract, mailedCode($contract))))->toBe(ContractProblem::Changed)
        ->and($contract->refresh()->status)->toBe(ContractStatus::AwaitingSignature);
});

it('never lets the terms or a signature be rewritten', function (): void {
    $contract = issued();

    expect(fn () => $contract->update(['total' => 1]))->toThrow(LogicException::class);
    $contract->refresh();
    signing($contract, mailedCode($contract));

    expect(fn () => $contract->signature()->firstOrFail()->update(['name' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $contract->refresh()->delete())->toThrow(LogicException::class);
});

it('is replaced by a newer offer until it is signed, and never after', function (): void {
    $contract = issued();
    $quotation = $contract->quotation;

    app(ReviseQuotation::class)->handle($quotation);
    expect($contract->refresh()->status)->toBe(ContractStatus::AwaitingSignature);

    app(SendQuotation::class)->handle($quotation->refresh());
    expect($contract->refresh()->status)->toBe(ContractStatus::Void)
        ->and($quotation->refresh()->contract())->toBeNull()
        ->and(contractProblem(fn () => mailedCode($contract)))->toBe(ContractProblem::NotOpen);

    app(AcceptQuotation::class)->handle($quotation->sentVersion() ?? throw new RuntimeException, []);
    $second = $quotation->contract() ?? throw new RuntimeException;
    signing($second, mailedCode($second));

    expect(fn () => app(ReviseQuotation::class)->handle($quotation->refresh()))
        ->toThrow(QuotationRefused::class, QuotationProblem::AlreadySigned->value);
});

it('cannot be signed after its date', function (): void {
    $contract = issued();
    $code = mailedCode($contract);
    travel(20)->days();

    expect(contractProblem(fn () => signing($contract, $code)))->toBe(ContractProblem::Expired)
        ->and(contractProblem(fn () => mailedCode($contract)))->toBe(ContractProblem::Expired);
});

it('uses the customer it already knows, and never shares an email between two', function (): void {
    $known = Customer::factory()->create(['phone' => '+201000000001', 'email' => null]);
    $lead = Lead::factory()->status(LeadStatus::VisitBooked)->create(['phone' => '+201000000001']);
    $contract = issued($lead);
    signing($contract, mailedCode($contract));

    expect($contract->refresh()->customer_id)->toBe($known->id)
        ->and($known->refresh()->email)->toBe('client@example.test')
        ->and($contract->email_taken)->toBeFalse();

    // Someone else, quoted at the same address.
    $other = issued(Lead::factory()->status(LeadStatus::VisitBooked)->create(['phone' => '+201000000002']));
    signing($other, mailedCode($other));

    expect($other->refresh()->email_taken)->toBeTrue()
        ->and($other->customer_id)->not->toBe($known->id)
        ->and(Customer::query()->find($other->customer_id)?->email)->toBeNull();
});

it('files one signed PDF and sends one copy', function (): void {
    $contract = issued();
    signing($contract, mailedCode($contract));

    // The queue runs at once in tests, so signing has filed it already.
    app(ArchiveContract::class)->handle($contract->refresh());

    expect(Storage::disk('local')->get((string) $contract->pdf_path))->toStartWith('%PDF');
    $mail = Messages::mail(MessageKind::ContractSigned);
    expect($mail->hasTo('client@example.test'))->toBeTrue()->and($mail->attachments())->toHaveCount(1);
});
