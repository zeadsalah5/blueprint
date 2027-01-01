<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\QuoteStep;
use Finishing\Crm\Filament\Resources\Pages\EditLead;
use Finishing\Crm\Filament\Resources\Pages\ListLeads;
use Finishing\Crm\Livewire\QuoteWizard;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $category = ServiceCategory::factory()->published()->create();

    Service::factory()->published()->create([
        'slug' => 'apartment-finishing',
        'service_category_id' => $category->id,
    ]);

    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi']);
});

/** The seeded service, by the slug the form posts. */
function seededService(string $slug = 'apartment-finishing'): Service
{
    return Service::query()->where('slug', $slug)->firstOrFail();
}

/** The seeded district, by the slug the form posts. */
function seededArea(string $slug = 'maadi'): Area
{
    return Area::query()->where('slug', $slug)->firstOrFail();
}

/** A component to call the pure helpers on, without a Livewire round trip. */
function wizard(): QuoteWizard
{
    return new QuoteWizard;
}

/**
 * Fills every step so a test can get to the end without repeating itself.
 *
 * @return Testable<QuoteWizard>
 */
function answeredWizard(): Testable
{
    return Livewire::test(QuoteWizard::class)
        ->set('propertyType', 'apartment')
        ->set('serviceSlugs', ['apartment-finishing'])
        ->set('governorateSlug', 'cairo')
        ->set('areaSlug', 'maadi')
        ->set('sizeSqm', 160)
        ->set('name', 'سيد التجريبي')
        ->set('phone', '01012345678')
        ->set('consent', true);
}

it('skips the attachments step while uploads are switched off', function (): void {
    expect(app(QuoteFormSettings::class)->uploads_enabled)->toBeFalse();

    $steps = QuoteStep::enabled(false);

    // The progress bar must never show a step nobody can reach.
    expect($steps)->toHaveCount(6)
        ->and($steps)->not->toContain(QuoteStep::Files);

    expect(QuoteStep::enabled(true))->toHaveCount(7);
});

it('validates the current step only', function (): void {
    Livewire::test(QuoteWizard::class)
        ->call('next')
        // Step one asks for the unit and nothing else: a visitor must not be
        // told about the phone number they have not been asked for yet.
        ->assertHasErrors('propertyType')
        ->assertHasNoErrors(['phone', 'name', 'areaSlug', 'consent']);
});

it('moves on once the current step is answered', function (): void {
    Livewire::test(QuoteWizard::class)
        ->set('propertyType', 'apartment')
        ->call('next')
        ->assertHasNoErrors()
        ->assertSet('step', QuoteStep::Services->value);
});

it('asks what kind of unit it is when the visitor picks "other"', function (): void {
    Livewire::test(QuoteWizard::class)
        ->set('propertyType', 'other')
        ->call('next')
        // An "other" with nothing in it tells us nothing at all.
        ->assertHasErrors('propertyTypeNote')
        ->set('propertyTypeNote', 'رووف')
        ->call('next')
        ->assertHasNoErrors();
});

it('names the kinds of unit in the language of the page', function (): void {
    expect(wizard()->propertyTypeOptions())->toMatchArray(['apartment' => 'شقة', 'retail' => 'محل تجاري']);

    app()->setLocale('en');

    expect(wizard()->propertyTypeOptions())->toBe([
        'apartment' => 'Apartment',
        'villa' => 'Villa',
        'duplex' => 'Duplex',
        'office' => 'Office',
        'retail' => 'Retail unit',
        'clinic' => 'Clinic',
        'other' => 'Other',
    ]);

    Livewire::test(QuoteWizard::class)->assertSee('Retail unit')->assertDontSee('محل تجاري');
});

it('separates the chosen services the way the language of the page does', function (string $locale, string $separator): void {
    $second = Service::factory()->published()->create([
        'service_category_id' => seededService()->service_category_id,
    ]);

    app()->setLocale($locale);

    $wizard = wizard();
    $wizard->serviceSlugs = ['apartment-finishing', $second->slug];

    expect($wizard->reviewRows()[(string) __('quote.step.Services')])->toContain($separator);
})->with([['ar', '، '], ['en', ', ']]);

it('keeps the answers through a page reload', function (): void {
    Livewire::test(QuoteWizard::class)
        ->set('propertyType', 'apartment')
        ->call('next')
        ->set('serviceSlugs', ['apartment-finishing'])
        ->call('next');

    // A fresh component is what a refresh produces. Livewire state alone does
    // not survive one, which is why the answers are in the session.
    Livewire::test(QuoteWizard::class)
        ->assertSet('step', QuoteStep::Location->value)
        ->assertSet('propertyType', 'apartment')
        ->assertSet('serviceSlugs', ['apartment-finishing']);
});

it('lets a visitor jump back to a step they reached, but no further', function (): void {
    $wizard = Livewire::test(QuoteWizard::class)
        ->set('propertyType', 'apartment')
        ->call('next')
        ->assertSet('furthest', QuoteStep::Services->value);

    $wizard->call('jumpTo', QuoteStep::Property->value)
        ->assertSet('step', QuoteStep::Property->value);

    // Forward is not navigation; it would skip the questions in between.
    $wizard->call('jumpTo', QuoteStep::Review->value)
        ->assertSet('step', QuoteStep::Property->value);
});

it('clears the city when the governorate changes', function (): void {
    Livewire::test(QuoteWizard::class)
        ->set('governorateSlug', 'cairo')
        ->set('areaSlug', 'maadi')
        ->set('governorateSlug', 'giza')
        // Otherwise the lead carries a district in the wrong governorate.
        ->assertSet('areaSlug', '');
});

it('clears the chosen area when the visitor says theirs is not listed', function (): void {
    Livewire::test(QuoteWizard::class)
        ->set('governorateSlug', 'cairo')
        ->set('areaSlug', 'maadi')
        ->set('areaNotListed', true)
        ->assertSet('areaSlug', '')
        ->assertSet('governorateSlug', '');
});

it('wants either a listed area or the visitor own words', function (): void {
    $wizard = Livewire::test(QuoteWizard::class)->set('step', QuoteStep::Location->value);

    $wizard->call('next')->assertHasErrors('areaSlug');

    $wizard->set('areaNotListed', true)
        ->call('next')
        ->assertHasErrors('areaNote');

    $wizard->set('areaNote', 'العين السخنة')
        ->call('next')
        ->assertHasNoErrors();
});

it('reports coverage for an area, and stays neutral where there is none', function (): void {
    // The badge is a count, not a yes/no: zero is "we will confirm", never a
    // refusal, because the company may well take the job.
    expect(wizard()->coverageFor('maadi'))->toBeInt()
        ->and(wizard()->coverageFor(''))->toBeNull()
        ->and(wizard()->coverageFor('nowhere'))->toBeNull();
});

it('keys the budget bands so the select posts the band and not its label', function (): void {
    $options = wizard()->budgetOptions();

    // Keyed 0,1,2… the array would be a PHP list, and the select component
    // would post the label text instead of the band.
    expect(array_keys($options))->not->toBe(range(0, count($options) - 1))
        ->and(array_key_first($options))->toBe('b0');
});

it('creates a lead with everything the visitor answered', function (): void {
    answeredWizard()
        ->set('budgetBand', 'b1')
        ->set('startWindow', '3m')
        ->set('preferredContact', 'whatsapp')
        ->set('notes', 'شقة على المحارة')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirectContains('/thank-you');

    $lead = Lead::query()->latest('id')->firstOrFail();

    $bounds = app(QuoteFormSettings::class)->budget_bands;

    expect($lead->source)->toBe(LeadSource::Quote)
        ->and($lead->name)->toBe('سيد التجريبي')
        ->and($lead->phone)->toBe('01012345678')
        ->and($lead->service_id)->toBe(seededService()->id)
        ->and($lead->area_id)->toBe(seededArea()->id)
        ->and($lead->size_sqm)->toBe(160)
        ->and($lead->start_window)->toBe('3m')
        ->and($lead->preferred_contact)->toBe('whatsapp')
        ->and($lead->budget_min?->piasters)->toBe($bounds[1])
        ->and($lead->budget_max?->piasters)->toBe($bounds[2])
        ->and($lead->hasConsent())->toBeTrue();
});

it('forgets the answers once the lead is in', function (): void {
    answeredWizard()->call('submit');

    // Otherwise the next visitor on a shared machine opens the wizard on
    // somebody else's answers.
    expect(session()->has(QuoteWizard::SESSION_KEY))->toBeFalse();
});

it('refuses to submit without consent, even from the last step', function (): void {
    answeredWizard()
        ->set('consent', false)
        ->call('submit')
        ->assertHasErrors('consent');

    expect(Lead::query()->count())->toBe(0);
});

it('revalidates every step on submit, so a tampered step counter gains nothing', function (): void {
    Livewire::test(QuoteWizard::class)
        // Straight to the end with nothing answered.
        ->set('step', QuoteStep::Review->value)
        ->set('consent', true)
        ->call('submit')
        ->assertHasErrors(['propertyType', 'serviceSlugs', 'areaSlug', 'name', 'phone']);

    expect(Lead::query()->count())->toBe(0);
});

it('stores a separate WhatsApp number only when the visitor says it differs', function (): void {
    answeredWizard()->call('submit');

    expect(Lead::query()->latest('id')->firstOrFail()->whatsapp)->toBeNull();

    answeredWizard()
        ->set('whatsappSame', false)
        ->set('whatsapp', '01234567890')
        ->call('submit');

    expect(Lead::query()->latest('id')->firstOrFail()->whatsapp)->toBe('01234567890');
});

it('keeps the visitor own words when no property tile fits', function (): void {
    answeredWizard()
        ->set('propertyType', 'other')
        ->set('propertyTypeNote', 'شاليه')
        ->call('submit');

    $lead = Lead::query()->latest('id')->firstOrFail();

    // The enum stays a closed set because the public projects filter runs on
    // it; the note is where "شاليه" lives, exactly as `area_note` works.
    expect($lead->property_type)->toBeNull()
        ->and($lead->property_type_note)->toBe('شاليه');
});

it('keeps every service chosen, in the order it was chosen, and shows them all to staff', function (): void {
    $second = Service::factory()->published()->create([
        'slug' => 'interior-painting',
        'service_category_id' => seededService()->service_category_id,
    ]);

    answeredWizard()
        ->set('serviceSlugs', ['interior-painting', 'apartment-finishing'])
        ->call('submit');

    $lead = Lead::query()->latest('id')->firstOrFail();

    expect($lead->service_id)->toBe($second->id)
        ->and($lead->services->modelKeys())->toBe([$second->id, seededService()->id])
        ->and((string) $lead->details)->not->toContain((string) $second->getTranslation('name', 'ar'));

    Role::findOrCreate(StaffRole::Admin->value, 'web');
    actingAs(User::factory()->role(StaffRole::Admin)->create());
    $names = [(string) $second->getTranslation('name', 'ar'), (string) seededService()->getTranslation('name', 'ar')];

    Livewire::test(EditLead::class, ['record' => $lead->ulid])->assertSee($names);
    Livewire::test(ListLeads::class)->assertSee($names)
        ->filterTable('services', seededService()->id)->assertCanSeeTableRecords([$lead]);
});

it('asks again for an email that is missing its ending', function (): void {
    // It is the only way anything reaches the customer.
    answeredWizard()->set('email', 'mona@gmail')->call('submit')->assertHasErrors(['email' => 'email'])
        ->set('email', 'mona@gmail.com')->call('submit')->assertHasNoErrors();

    expect(Lead::query()->sole()->email)->toBe('mona@gmail.com');
});

it('stops a flood of requests from one address', function (): void {
    foreach (range(1, 6) as $ignored) {
        answeredWizard()->call('submit')->assertHasNoErrors();
    }

    answeredWizard()->call('submit')->assertHasErrors('consent');

    expect(Lead::query()->count())->toBe(6);
});
