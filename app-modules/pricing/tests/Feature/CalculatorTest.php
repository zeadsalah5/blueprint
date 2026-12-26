<?php

declare(strict_types=1);

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Filament\Resources\Pages\EditLead;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Tests\Support as Messages;
use Finishing\Pricing\Actions\CalculateEstimate;
use Finishing\Pricing\Actions\PublishPricing;
use Finishing\Pricing\Actions\RenderEstimatePdf;
use Finishing\Pricing\Actions\SetPrice;
use Finishing\Pricing\Data\EstimateInput;
use Finishing\Pricing\Data\PriceData;
use Finishing\Pricing\Filament\Pages\PricingSettingsPage;
use Finishing\Pricing\Livewire\CostCalculator;
use Finishing\Pricing\Models\Estimate;
use Finishing\Pricing\Models\EstimateTemplate;
use Finishing\Pricing\Settings\PricingSettings;
use Finishing\Pricing\Support\PriceBook;
use Finishing\Pricing\Support\PricingVisibility;
use Finishing\Seo\Actions\AllowIndexing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();

    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    $level = FinishingLevel::query()->create([
        'is_active' => true,
        'key' => QualityTier::Economy, 'slug' => 'economy', 'name' => ['ar' => 'اقتصادي', 'en' => 'Economy'],
    ]);
    $finishing = Service::factory()->create(['slug' => 'finishing', 'name' => ['ar' => 'تشطيب كامل', 'en' => 'Full finishing']]);
    $electric = Service::factory()->create(['slug' => 'electric', 'name' => ['ar' => 'كهرباء', 'en' => 'Electrical']]);
    $paper = Service::factory()->create(['slug' => 'wallpaper', 'name' => ['ar' => 'ورق حائط', 'en' => 'Wallpaper']]);

    $template = EstimateTemplate::query()->create(['property_type' => PropertyType::Apartment]);
    $template->items()->createMany([
        ['service_id' => $finishing->id, 'unit' => PriceUnit::SquareMetre, 'qty_per_sqm' => 1],
        ['service_id' => $electric->id, 'unit' => PriceUnit::Point, 'qty_fixed' => 4, 'qty_per_room' => 6],
        ['service_id' => $paper->id, 'unit' => PriceUnit::SquareMetre, 'qty_per_room' => 10, 'is_optional' => true],
    ]);

    price('finishing', 1_000_00, 1_500_00, PriceUnit::SquareMetre, $level->id);
    price('electric', 200_00, 300_00, PriceUnit::Point);
    price('wallpaper', 101_00, 101_00);
});

function price(string $slug, ?int $min, ?int $max, PriceUnit $unit = PriceUnit::SquareMetre, ?int $level = null): void
{
    app(SetPrice::class)->handle(new PriceData(
        serviceId: (int) Service::query()->where('slug', $slug)->value('id'),
        finishingLevelId: $level,
        unit: $unit,
        minPrice: $min,
        maxPrice: $max,
        effectiveFrom: PriceBook::today(),
    ));
}

function level(): int
{
    return (int) FinishingLevel::query()->value('id');
}

/** @param  array<int, string>  $extras */
function estimateInput(array $extras = []): EstimateInput
{
    return new EstimateInput(PropertyType::Apartment, sqm: 100, rooms: 3, bathrooms: 1, finishingLevelId: level(), extras: $extras);
}

/** @return Testable<CostCalculator> */
function answered(): Testable
{
    return Livewire::test(CostCalculator::class)
        ->set('propertyType', 'apartment')->call('next')
        ->set('sqm', 100)->set('rooms', 3)->set('bathrooms', 1)->call('next')
        ->set('finishingLevelId', level())->call('next')
        ->call('next')
        ->assertHasNoErrors();
}

function unlocked(string $email = ''): Estimate
{
    answered()
        ->set('name', 'منى أحمد')->set('phone', '01012345678')->set('email', $email)->set('consent', true)
        ->call('unlock')
        ->assertHasNoErrors()
        // Exactly this: with a #fragment the browser would not reload.
        ->assertRedirect(lroute('calculator'));

    return Estimate::query()->sole();
}

it('asks again for an email that is missing its ending', function (): void {
    app(PublishPricing::class)->handle(true);
    answered()->set('name', 'منى أحمد')->set('phone', '01012345678')->set('email', 'mona@gmail')->set('consent', true)
        ->call('unlock')->assertHasErrors(['email' => 'email']);
});

it('adds the lines up into a range', function (): void {
    $result = app(CalculateEstimate::class)->handle(estimateInput());

    // 100 m² x 1000-1500, plus 22 points x 200-300.
    expect($result?->totalMin)->toBe(104_400_00)->and($result?->totalMax)->toBe(156_600_00)
        ->and($result?->lines)->toHaveCount(2);
});

it('counts an extra only when it is chosen, and rounds outwards', function (): void {
    $extra = EstimateTemplate::query()->sole()->items()->where('is_optional', true)->sole();
    $line = app(CalculateEstimate::class)->handle(estimateInput([$extra->ulid]))->lines[2] ?? null;

    // 30 m² x 101 = 3030, so 3000 to 3050.
    expect($line?->totalMin)->toBe(3_000_00)->and($line?->totalMax)->toBe(3_050_00);
});

it('gives no total rather than one with a line missing', function (): void {
    price('electric', null, null, PriceUnit::Point);

    expect(app(CalculateEstimate::class)->handle(estimateInput()))->toBeNull();
});

it('hides both pages until pricing is published', function (string $path): void {
    get($path)->assertNotFound();

    actingAs(User::factory()->role(StaffRole::SalesAgent)->create());
    get($path)->assertNotFound();

    actingAs(User::factory()->role(StaffRole::Admin)->create());
    get($path)->assertOk()->assertSee('noindex', false);
    app(AllowIndexing::class)->handle(true);

    auth()->logout();
    app(PublishPricing::class)->handle(true);
    get($path)->assertOk()->assertDontSee('content="noindex', false);
    get('/en'.$path)->assertOk();
})->with(['/prices', '/cost-calculator']);

it('lists the pages in the sitemap only while they are public', function (): void {
    expect(get('/sitemap-pages.xml')->content())->not->toContain('/prices');
    app(PublishPricing::class)->handle(true);
    expect(get('/sitemap-pages.xml')->content())->toContain('/prices')->toContain('/cost-calculator');
});

it('will not publish an empty price list', function (): void {
    price('finishing', null, null, PriceUnit::SquareMetre, level());
    price('electric', null, null, PriceUnit::Point);
    price('wallpaper', null, null);

    expect(fn () => app(PublishPricing::class)->handle(true))->toThrow(InvalidArgumentException::class);
    expect(app(PricingVisibility::class)->isPublic())->toBeFalse();
});

it('shows and publishes nothing for a level that is still inactive', function (): void {
    FinishingLevel::query()->update(['is_active' => false]);

    expect(fn () => app(PublishPricing::class)->handle(true))->toThrow(InvalidArgumentException::class);

    actingAs(User::factory()->role(StaffRole::Admin)->create());
    get('/prices')->assertOk()->assertSee(__('prices.empty'))->assertDontSee('<table', false);
    get('/cost-calculator')->assertOk()->assertSee(__('calc.notReady'));
    get('/admin/pricing-settings')->assertOk();
});

it('answers first, in a real table, with its schema', function (): void {
    app(PublishPricing::class)->handle(true);
    $settings = app(PricingSettings::class);
    $settings->headline_service_id = (int) Service::query()->where('slug', 'finishing')->value('id');
    $settings->faqs = [['question_ar' => 'هل السعر نهائي؟', 'answer_ar' => 'لا، بعد المعاينة.', 'question_en' => null, 'answer_en' => null]];
    $settings->save();

    $html = get('/prices')->assertOk()
        ->assertSee('سعر المتر في تشطيب كامل من 1,000 إلى 1,500 جنيه')
        ->assertSee('"@type":"Dataset"', false)
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('"dateModified":"'.PriceBook::today(), false)
        ->content();

    expect(substr_count($html, '<h1'))->toBe(1);
});

it('shows a changed price at once, on the page and in the calculator', function (): void {
    app(PublishPricing::class)->handle(true);
    get('/prices')->assertSee('1,000 – 1,500');

    price('finishing', 2_000_00, 2_500_00, PriceUnit::SquareMetre, level());

    get('/prices')->assertSee('2,000 – 2,500')->assertDontSee('1,000 – 1,500');
    answered()->assertSee('204,400');
})->group('acceptance');

it('walks the four steps, checking one at a time', function (): void {
    app(PublishPricing::class)->handle(true);

    Livewire::test(CostCalculator::class)
        ->call('next')->assertHasErrors('propertyType')
        ->set('propertyType', 'villa')->call('next')->assertHasErrors('propertyType')
        ->set('propertyType', 'apartment')->call('next')->assertHasNoErrors()->assertSet('step', 2)
        ->call('next')->assertHasErrors(['sqm', 'rooms', 'bathrooms'])
        ->call('jumpTo', 5)->assertSet('step', 2);

    // The answers survive a refresh.
    Livewire::test(CostCalculator::class)->assertSet('propertyType', 'apartment')->assertSet('step', 2);
});

it('shows the range before asking who is there, and no line by line', function (): void {
    app(PublishPricing::class)->handle(true);

    answered()->assertSee('من 104,400 إلى 156,600 ج.م')->assertSee(__('calc.gateT'))->assertDontSee(__('calc.unitPrice'));
    expect(Lead::query()->count())->toBe(0);
});

it('needs a name, a phone and consent for the details', function (): void {
    app(PublishPricing::class)->handle(true);

    answered()->call('unlock')->assertHasErrors(['name', 'phone', 'consent']);
    expect(Lead::query()->count())->toBe(0);
});

it('ignores a bot that fills the hidden field', function (): void {
    app(PublishPricing::class)->handle(true);

    answered()->set('website', 'x')->set('name', 'Bot')->set('phone', '01012345678')->set('consent', true)->call('unlock');
    expect(Lead::query()->count())->toBe(0);
});

it('saves the estimate on a calculator lead and unlocks it', function (): void {
    Mail::fake();
    app(PublishPricing::class)->handle(true);
    $estimate = unlocked();
    $lead = Lead::query()->sole();

    expect($lead->source)->toBe(LeadSource::Calculator)
        ->and($lead->size_sqm)->toBe(100)
        ->and($lead->hasConsent())->toBeTrue()
        ->and($estimate->lead_id)->toBe($lead->id)
        ->and($estimate->items)->toHaveCount(2);

    Mail::assertNothingQueued();
    Livewire::test(CostCalculator::class)->assertSee(__('calc.unitPrice'))->assertSee($lead->reference);
});

it('keeps the figures the customer saw after prices change', function (): void {
    app(PublishPricing::class)->handle(true);
    $estimate = unlocked();
    price('finishing', 9_000_00, 9_500_00, PriceUnit::SquareMetre, level());

    expect($estimate->refresh()->result()->totalMin)->toBe(104_400_00);
    Livewire::test(CostCalculator::class)->assertSee('104,400');
});

it('mails the pdf to someone who gave an address', function (): void {
    Mail::fake();
    app(PublishPricing::class)->handle(true);
    unlocked('mona@example.test');

    $mail = Messages::mail(MessageKind::EstimateReady);
    expect($mail->hasTo('mona@example.test'))->toBeTrue()->and($mail->attachments())->toHaveCount(1)
        ->and($mail->render())->toContain('104,400', Lead::query()->sole()->reference);
});

it('renders the pdf in both languages, with the arabic font inside', function (string $locale): void {
    app(PublishPricing::class)->handle(true);
    $estimate = unlocked();
    $estimate->update(['locale' => $locale]);
    app()->setLocale('ar');

    $pdf = app(RenderEstimatePdf::class)->handle($estimate);

    expect($pdf)->toStartWith('%PDF-')->toContain('IBMPlexSansArabic')
        ->and(app()->getLocale())->toBe('ar');
})->with(['ar', 'en']);

it('shows the saved estimate on the lead, and downloads it', function (): void {
    app(PublishPricing::class)->handle(true);
    unlocked();
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    Livewire::test(EditLead::class, ['record' => Lead::query()->sole()->getRouteKey()])
        ->assertSee('من 104,400 إلى 156,600 ج.م')
        ->assertSee('كهرباء')
        ->callAction('estimatePdf')
        ->assertFileDownloaded();

    $other = Lead::factory()->create();
    Livewire::test(EditLead::class, ['record' => $other->getRouteKey()])
        ->assertActionHidden('estimatePdf')->assertDontSee('تقدير الحاسبة');
});

it('publishes from the panel, for managers only', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesAgent)->create());
    expect(PricingSettingsPage::canAccess())->toBeFalse();

    actingAs(User::factory()->role(StaffRole::SalesManager)->create());
    Livewire::test(PricingSettingsPage::class)->fillForm(['is_public' => true])->call('save')->assertHasNoFormErrors();
    expect(app(PricingVisibility::class)->isPublic())->toBeTrue();
});
