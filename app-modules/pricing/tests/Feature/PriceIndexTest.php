<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Pricing\Actions\BuildPriceIndex;
use Finishing\Pricing\Actions\GetPriceIndex;
use Finishing\Pricing\Actions\PublishPriceIndex;
use Finishing\Pricing\Contracts\AcceptedOffers;
use Finishing\Pricing\Data\AcceptedOffer;
use Finishing\Pricing\Filament\Pages\PricingSettingsPage;
use Finishing\Pricing\Models\PriceIndexSnapshot;
use Finishing\Pricing\Support\IndexAverage;
use Finishing\Pricing\Support\TrendChart;
use Finishing\Sales\Actions\AcceptQuotation;
use Finishing\Sales\Actions\CreateQuotation;
use Finishing\Sales\Actions\ReviseQuotation;
use Finishing\Sales\Actions\SaveQuotationDraft;
use Finishing\Sales\Actions\SendQuotation;
use Finishing\Sales\Data\QuotedUnit;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Tests\Support as Sales;
use Finishing\Seo\Actions\AllowIndexing;
use Finishing\Seo\Actions\BuildLlmsTxt;
use Finishing\Seo\Support\StaticPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(fn () => Mail::fake());

function tier(QualityTier $tier = QualityTier::Standard): FinishingLevel
{
    return FinishingLevel::query()->where('key', $tier)->first() ?? FinishingLevel::query()->create(['key' => $tier, 'slug' => $tier->value, 'name' => ['ar' => $tier->label(), 'en' => $tier->value], 'is_active' => true]);
}

/**
 * Stands in for `sales`.
 *
 * @param  list<AcceptedOffer>  $offers
 */
function sold(array $offers): void
{
    app()->bind(AcceptedOffers::class, static fn () => new class($offers) implements AcceptedOffers
    {
        /** @param list<AcceptedOffer> $offers */
        public function __construct(private readonly array $offers) {}

        public function between(CarbonImmutable $from, CarbonImmutable $until): array
        {
            return $this->offers;
        }
    });
}

/** @return list<AcceptedOffer> */
function many(int $count, ?int $area = null, int $price = 8_000_00): array
{
    return array_map(static fn (int $i): AcceptedOffer => new AcceptedOffer(tier()->id, $area, $price + $i * 10_00), range(1, $count));
}

function build(string $month = '2026-05'): int
{
    return app(BuildPriceIndex::class)->handle(CarbonImmutable::parse($month.'-01'));
}

/** An offer of 20,150 before tax. */
function accepted(QuotedUnit $unit, ?Lead $lead = null): Quotation
{
    Sales::publish();
    $lead ??= Lead::factory()->status(LeadStatus::VisitBooked)->create();
    $quotation = app(CreateQuotation::class)->handle($lead->id);
    app(SaveQuotationDraft::class)->handle($quotation, Sales::sections(), 'client@example.test', null, $unit);
    app(SendQuotation::class)->handle($quotation);
    accept($quotation);

    return $quotation->refresh();
}

function accept(Quotation $quotation): void
{
    $version = $quotation->refresh()->sentVersion() ?? throw new RuntimeException;
    app(AcceptQuotation::class)->handle($version, []);
}

it('publishes ten offers and not nine, nor ten when one is far off', function (): void {
    $prices = static fn (int $count): array => array_map(static fn (int $i): int => 8_000_00 + $i * 10_00, range(1, $count));

    expect(IndexAverage::of([]))->toBeNull()
        ->and(IndexAverage::of($prices(9)))->toBeNull()
        ->and(IndexAverage::of([...$prices(9), 40_000_00]))->toBeNull()
        ->and(IndexAverage::of([...$prices(10), 40_000_00]))->toBe([8_050_00, 10])
        ->and(IndexAverage::of(array_fill(0, 10, 8_123_45)))->toBe([8_100_00, 10]);
});

it('keeps no trace of a figure it may not publish', function (): void {
    sold(many(9));
    app(PublishPriceIndex::class)->handle(true);

    expect(build())->toBe(0)
        ->and(PriceIndexSnapshot::query()->sole()->only('per_sqm', 'offers'))->toBe(['per_sqm' => null, 'offers' => null])
        ->and(app(GetPriceIndex::class)->handle('ar'))->toBeNull()
        ->and(app(StaticPages::class)->names())->not->toContain('price-index');

    foreach (['/price-index', '/en/price-index', '/embed/price-index'] as $path) {
        get($path)->assertNotFound()->assertDontSee('8,0');
    }
});

it('borrows the wider area for an area with too few, and says so', function (): void {
    $giza = Area::factory()->create(['level' => AreaLevel::Governorate, 'name' => ['ar' => 'الجيزة', 'en' => 'Giza']]);
    $october = Area::factory()->create(['level' => AreaLevel::City, 'parent_id' => $giza->id, 'name' => ['ar' => 'أكتوبر', 'en' => 'October']]);
    $zayed = Area::factory()->create(['level' => AreaLevel::City, 'parent_id' => $giza->id, 'name' => ['ar' => 'زايد', 'en' => 'Zayed']]);
    $luxury = tier(QualityTier::Premium);
    sold([...many(10, $october->id), ...many(3, $zayed->id), ...array_map(static fn (AcceptedOffer $o): AcceptedOffer => new AcceptedOffer($luxury->id, $o->areaId, $o->perSqm), [...many(6, $october->id), ...many(5, $giza->id)])]);
    build();
    $index = app(GetPriceIndex::class)->handle('ar') ?? throw new RuntimeException;
    $names = array_column($index->rows, 'name');

    expect($names)->toBe([null, 'الجيزة', 'أكتوبر'])
        ->and($index->rows[2]['cells'][tier()->id] ?? null)->toMatchArray(['offers' => 10, 'from' => null])
        ->and($index->rows[2]['cells'][$luxury->id]['from'] ?? null)->toBe('الجيزة');
});

it('writes a month once, and the same when it is run again', function (): void {
    sold(many(12));
    travelTo(CarbonImmutable::parse('2026-06-03 04:10', 'Africa/Cairo'));

    expect(Artisan::call('pricing:build-index'))->toBe(0)
        ->and(PriceIndexSnapshot::query()->sole()->month->toDateString())->toBe('2026-05-01');
    $first = PriceIndexSnapshot::query()->sole()->id;
    Artisan::call('pricing:build-index');
    expect(PriceIndexSnapshot::query()->sole()->id)->toBe($first);
    Artisan::call('pricing:build-index', ['month' => '2026-05']);
    expect(PriceIndexSnapshot::query()->count())->toBe(1)
        ->and(Artisan::call('pricing:build-index', ['month' => '2026-06']))->toBe(1)
        ->and(Artisan::call('pricing:build-index', ['month' => 'may']))->toBe(1);
});

it('takes accepted offers for whole units, the latest of each customer', function (): void {
    travelTo('2026-05-10 10:00:00');
    $whole = new QuotedUnit(100, tier()->id, true);
    $lead = Lead::factory()->status(LeadStatus::VisitBooked)->create(['area_id' => Area::factory()->create()->id]);
    accepted($whole, $lead);
    accepted(new QuotedUnit(100, tier()->id, false));
    accepted(new QuotedUnit(null, null, true));
    travelTo('2026-05-11 10:00:00');
    accepted(new QuotedUnit(50, tier()->id, true), $lead);
    $find = static fn (string $from, string $until): array => app(AcceptedOffers::class)->between(CarbonImmutable::parse($from), CarbonImmutable::parse($until));

    $found = $find('2026-05-01', '2026-06-01');
    $subtotal = Quotation::query()->latest('id')->firstOrFail()->sentVersion()?->response->subtotal ?? 0;
    expect($found)->toHaveCount(1)
        ->and($found[0]->perSqm)->toBe((int) round($subtotal / 50))
        ->and($found[0]->areaId)->toBe($lead->area_id)
        ->and($find('2026-06-01', '2026-07-01'))->toBe([]);
});

it('starts from what the customer wrote, carries it to the next version, and seals it', function (): void {
    Sales::publish();
    $lead = Lead::factory()->status(LeadStatus::VisitBooked)->create(['size_sqm' => 140, 'finishing_level_id' => tier()->id]);
    $quotation = Sales::sent($lead);
    $sent = $quotation->sentVersion() ?? throw new RuntimeException;
    expect($sent->only('size_sqm', 'finishing_level_id', 'is_whole_unit'))->toBe(['size_sqm' => 140, 'finishing_level_id' => tier()->id, 'is_whole_unit' => false])
        ->and(fn () => $sent->update(['size_sqm' => 90]))->toThrow(LogicException::class);

    $draft = app(ReviseQuotation::class)->handle($quotation);
    expect($draft->size_sqm)->toBe(140);
    // Revised and not answered: nobody has agreed to this price.
    expect(app(AcceptedOffers::class)->between(CarbonImmutable::now()->subDay(), CarbonImmutable::now()->addDay()))->toBe([]);
});

it('shows the page to everyone once it is open, and to staff before', function (): void {
    sold(many(12));
    build();
    get('/price-index')->assertNotFound();
    get('/embed/price-index')->assertNotFound();

    Role::findOrCreate(StaffRole::Admin->value, 'web');
    actingAs(User::factory()->role(StaffRole::Admin)->create());
    get('/price-index')->assertOk()->assertSee('noindex', false);
    auth()->logout();

    // Through the panel, as the owner would.
    actingAs(User::factory()->role(StaffRole::Admin)->create());
    Livewire::test(PricingSettingsPage::class)->fillForm(['index_is_public' => true])->call('save')->assertHasNoFormErrors();
    auth()->logout();
    app(AllowIndexing::class)->handle(true);
    $page = get('/price-index')->assertOk()->assertSee('8,050')->assertSee('"@type":"Dataset"', false)->assertDontSee('noindex', false);
    expect(substr_count((string) $page->getContent(), '<h1'))->toBe(1)
        ->and(app(StaticPages::class)->names())->toContain('price-index')
        ->and(app(BuildLlmsTxt::class)->handle('en'))->toContain('/en/price-index');
    get('/en/price-index')->assertOk()->assertSee('EGP');
});

it('lets other sites frame the widget, and only the widget', function (): void {
    app(AllowIndexing::class)->handle(true);
    sold(many(12));
    build();
    app(PublishPriceIndex::class)->handle(true);
    $widget = get('/embed/price-index')->assertOk()->assertSee('8,050')->assertDontSee('<script', false)
        ->assertHeaderMissing('X-Frame-Options')->assertHeader('X-Robots-Tag', 'noindex');

    expect($widget->headers->getCookies())->toBe([])
        ->and($widget->headers->get('Content-Security-Policy'))->toContain('frame-ancestors *');
    $page = get('/price-index')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    expect($page->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'");
});

it('draws the year from zero, and nothing for a single month', function (): void {
    sold(many(12));
    build('2026-04');
    $index = app(GetPriceIndex::class)->handle('ar') ?? throw new RuntimeException;
    expect(TrendChart::of($index))->toBeNull();

    sold(many(12, null, 9_000_00));
    build('2026-05');
    app(PublishPriceIndex::class)->handle(true);
    $index = app(GetPriceIndex::class)->handle('ar');
    $chart = TrendChart::of($index) ?? throw new RuntimeException;
    expect($chart['ticks'][0]['label'])->toBe('0')
        ->and($chart['lines'])->toHaveCount(1)
        ->and($chart['lines'][0]['dots'][1]['y'])->toBeLessThan($chart['lines'][0]['dots'][0]['y']);
    get('/price-index')->assertSee('<svg viewBox="0 0 360 220"', false)->assertSee('9,050');
});
