<?php

declare(strict_types=1);

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Filament\Resources\Pages\EditLead;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Sales\Actions\PublishQuotations;
use Finishing\Sales\Enums\PublishProblem;
use Finishing\Sales\Enums\QuotationStatus;
use Finishing\Sales\Exceptions\CannotPublish;
use Finishing\Sales\Filament\Pages\SalesSettingsPage;
use Finishing\Sales\Filament\Resources\Pages\EditQuotation;
use Finishing\Sales\Filament\Resources\Pages\ListQuotations;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Settings\SalesSettings;
use Finishing\Sales\Support\DraftForm;
use Finishing\Sales\Support\Quantity;
use Finishing\Sales\Support\QuotationVisibility;
use Finishing\Sales\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();

    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

function staff(StaffRole $role): User
{
    $user = User::factory()->role($role)->create();
    actingAs($user);

    return $user;
}

/** @return array<int, array<string, mixed>> */
function typed(string $price = '300.50'): array
{
    return [['name' => 'المطبخ', 'items' => [[
        'service_id' => null, 'finishing_level_id' => null, 'name' => 'سيراميك حوائط',
        'unit' => PriceUnit::SquareMetre->value, 'quantity' => '12.5',
        'options' => [['material_id' => null, 'name' => 'سيراميك', 'unit_price' => $price]],
    ]]]];
}

it('starts from a lead with a visit, and then opens the same one', function (): void {
    staff(StaffRole::SalesManager);
    $early = Lead::factory()->create();
    Livewire::test(EditLead::class, ['record' => $early->ulid])->assertActionHidden('quotation');

    $lead = Lead::factory()->status(LeadStatus::VisitBooked)->create();
    Livewire::test(EditLead::class, ['record' => $lead->ulid])->callAction('quotation')->assertRedirect();
    Livewire::test(EditLead::class, ['record' => $lead->ulid])->callAction('quotation')->assertRedirect();

    expect(Quotation::query()->where('lead_id', $lead->id)->count())->toBe(1);
});

it('asks for the size and the level of a whole unit, and keeps them', function (): void {
    staff(StaffRole::SalesManager);
    $quotation = Support::draft();
    $level = FinishingLevel::query()->create(['key' => QualityTier::Standard, 'slug' => 'standard', 'name' => ['ar' => 'متوسط', 'en' => 'Standard'], 'is_active' => true]);

    Livewire::test(EditQuotation::class, ['record' => $quotation->ulid])
        ->fillForm(['is_whole_unit' => true, 'size_sqm' => null, 'finishing_level_id' => null])
        ->call('save')->assertHasFormErrors(['size_sqm' => 'required', 'finishing_level_id' => 'required'])
        ->fillForm(['size_sqm' => 120, 'finishing_level_id' => $level->id])
        ->call('save')->assertHasNoFormErrors();

    $version = $quotation->refresh()->latestVersion ?? throw new RuntimeException;
    expect([$version->size_sqm, $version->finishing_level_id, $version->is_whole_unit])->toBe([120, $level->id, true]);
});

it('is written, saved, sent and revised in the panel', function (): void {
    staff(StaffRole::SalesManager);
    Support::publish();
    $quotation = Support::draft(email: null);

    $page = Livewire::test(EditQuotation::class, ['record' => $quotation->ulid])
        ->fillForm(['customer_email' => 'Client@Example.test', 'sections' => typed(), 'note' => 'ملاحظة'])
        ->call('save')->assertHasNoFormErrors();

    // 12.5 x 300.50
    expect($quotation->draft()?->total)->toBe(375_625)->and($quotation->refresh()->customer_email)->toBe('client@example.test');

    // What is on screen is what goes out, saved or not.
    $page->fillForm(['sections' => typed('400')])->callAction('send');
    expect($quotation->refresh()->status)->toBe(QuotationStatus::Sent)
        ->and($quotation->sentVersion()?->total)->toBe(500_000);

    Livewire::test(EditQuotation::class, ['record' => $quotation->ulid])
        ->assertActionHidden('send')->assertActionVisible('whatsapp')
        ->callAction('revise');
    expect($quotation->draft()?->number)->toBe(2);
});

it('refuses bad numbers, and says why it was not sent', function (): void {
    staff(StaffRole::SalesManager);
    Support::publish();
    $quotation = Support::draft(email: null);

    Livewire::test(EditQuotation::class, ['record' => $quotation->ulid])
        ->fillForm(['sections' => typed('١٢ جنيه')])
        ->call('save')->assertHasFormErrors();

    Livewire::test(EditQuotation::class, ['record' => $quotation->ulid])
        ->callAction('send')->assertNotified(__('quotation.problem.email_missing', [], 'ar'));

    expect($quotation->refresh()->status)->toBe(QuotationStatus::Draft);
});

it('loses nothing between the form and the draft', function (): void {
    $draft = Support::draft()->draft() ?? throw new RuntimeException;

    expect(DraftForm::toDraft(DraftForm::fromVersion($draft), 'ar'))->toEqual(Support::sections())
        ->and(Quantity::parse('12.5'))->toBe(12_500)
        ->and(Quantity::parse('0.045'))->toBe(45)
        ->and(Quantity::text(1_250_045))->toBe('1,250.045');
});

it('shows an agent the quotations of their own leads only', function (): void {
    $agent = staff(StaffRole::SalesAgent);
    $mine = Support::draft(lead: Lead::factory()->status(LeadStatus::VisitBooked)->assignedTo($agent->id)->create());
    $other = Support::draft();

    Livewire::test(ListQuotations::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$other]);
    get("/admin/quotations/{$mine->ulid}/edit")->assertOk();
    get("/admin/quotations/{$other->ulid}/edit")->assertNotFound();

    expect($agent->can('update', $mine))->toBeTrue()->and($agent->can('view', $other))->toBeFalse()->and($agent->can('delete', $mine))->toBeFalse();
    get('/admin/sales-settings')->assertForbidden();
});

it('is closed to staff outside sales', function (StaffRole $role): void {
    staff($role);
    get('/admin/quotations')->assertForbidden();
})->with([StaffRole::ContentEditor, StaffRole::Finance, StaffRole::ProjectManager]);

it('stays closed to customers without a contract and a working mailbox', function (): void {
    staff(StaffRole::Admin);
    $form = [
        'is_public' => true, 'validity_days' => 10, 'tax_rate' => '14.5', 'contract_body' => 'نص تجريبي {اسم_العميل}',
        'milestones' => [['name' => 'مقدم', 'percent' => '40'], ['name' => 'تسليم', 'percent' => '50']],
    ];
    $visible = fn (): bool => app(QuotationVisibility::class)->isPublic();

    // 90% is not a schedule.
    Livewire::test(SalesSettingsPage::class)->fillForm($form)->call('save')->assertNotified(PublishProblem::NoContract->message());

    $form['milestones'][1]['percent'] = '60';
    Livewire::test(SalesSettingsPage::class)->fillForm($form)->call('save');
    $settings = app(SalesSettings::class);
    $settings->refresh();
    expect($visible())->toBeFalse();
    expect($settings->tax_rate)->toBe(1_450)
        ->and($settings->milestones)->toBe([['name' => 'مقدم', 'percent' => 4_000], ['name' => 'تسليم', 'percent' => 6_000]]);

    config(['mail.default' => 'smtp', 'mail.from.address' => 'sales@company.test']);
    Livewire::test(SalesSettingsPage::class)->fillForm(['is_public' => true])->call('save');
    expect($visible())->toBeTrue();

    app(SalesSettings::class)->fill(['contract_body' => ''])->save();
    expect(fn () => app(PublishQuotations::class)->handle(true))->toThrow(CannotPublish::class);

    app(PublishQuotations::class)->handle(false);
    expect($visible())->toBeFalse();
});
