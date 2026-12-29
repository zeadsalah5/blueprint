<?php

declare(strict_types=1);

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Content\Database\Seeders\PageSeeder;
use Finishing\Content\Enums\BlockType;
use Finishing\Content\Enums\PageKey;
use Finishing\Content\Models\Page;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;
use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

/**
 * Every JSON-LD document on a page, decoded.
 *
 * @return list<array<string, mixed>>
 */
function graphsOn(string $path): array
{
    $html = (string) get($path)->assertOk()->getContent();

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    return array_map(
        static function (string $json): array {
            $decoded = json_decode($json, true);

            expect($decoded)->toBeArray("JSON-LD did not parse: {$json}");

            return $decoded;
        },
        $matches[1],
    );
}

/**
 * @param  list<array<string, mixed>>  $graphs
 * @return array<string, mixed>|null
 */
function graphOfType(array $graphs, string $type): ?array
{
    foreach ($graphs as $graph) {
        if (($graph['@type'] ?? null) === $type) {
            return $graph;
        }
    }

    return null;
}

beforeEach(function (): void {
    $company = app(CompanySettings::class);
    $company->name = ['ar' => 'شركة التشطيبات', 'en' => 'The Finishing Company'];
    $company->save();
});

it('emits valid, context-carrying JSON-LD on every page type', function (): void {
    $category = ServiceCategory::factory()->published()->create();
    $service = Service::factory()->published()->create([
        'service_category_id' => $category->id,
        'slug' => 'apartment-finishing',
        'name' => ['ar' => 'تشطيب شقق', 'en' => 'Apartment finishing'],
    ]);

    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi', 'name' => ['ar' => 'المعادي', 'en' => 'Maadi']]);

    foreach (['/', '/services', '/services/apartment-finishing', '/areas', '/areas/maadi'] as $path) {
        $graphs = graphsOn($path);

        expect($graphs)->not->toBeEmpty("{$path} emitted no structured data");

        foreach ($graphs as $graph) {
            expect($graph['@context'] ?? null)->toBe('https://schema.org', "{$path} emitted a graph with no @context")
                ->and($graph['@type'] ?? null)->toBeString();
        }
    }
});

it('puts the blueprint\'s types on the pages the blueprint names', function (): void {
    $category = ServiceCategory::factory()->published()->create();
    Service::factory()->published()->create([
        'service_category_id' => $category->id,
        'slug' => 'apartment-finishing',
    ]);
    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi']);

    expect(graphOfType(graphsOn('/'), 'HomeAndConstructionBusiness'))->not->toBeNull()
        ->and(graphOfType(graphsOn('/'), 'WebSite'))->not->toBeNull()
        ->and(graphOfType(graphsOn('/services'), 'ItemList'))->not->toBeNull()
        ->and(graphOfType(graphsOn('/services/apartment-finishing'), 'Service'))->not->toBeNull()
        ->and(graphOfType(graphsOn('/services/apartment-finishing'), 'BreadcrumbList'))->not->toBeNull()
        ->and(data_get(graphOfType(graphsOn('/areas/maadi'), 'WebPage'), 'mainEntity.@type'))->toBe('Place');
});

it('numbers breadcrumbs from one and leaves the last without a URL', function (): void {
    $category = ServiceCategory::factory()->published()->create();
    Service::factory()->published()->create(['service_category_id' => $category->id, 'slug' => 'apartment-finishing']);

    $crumbs = graphOfType(graphsOn('/services/apartment-finishing'), 'BreadcrumbList');

    expect($crumbs)->not->toBeNull();

    $items = $crumbs['itemListElement'] ?? [];
    $positions = array_column($items, 'position');

    expect($positions)->toBe(range(1, count($items)))
        ->and(end($items))->not->toHaveKey('item', 'the current page is the end of the trail, not a link');
});

it('never invents an address or a rating the owner has not entered', function (): void {
    // CompanySettings is seeded empty and is a service-area business by
    // default, so there is nothing to say — and nothing is said.
    $business = graphOfType(graphsOn('/'), 'HomeAndConstructionBusiness');

    expect($business)->not->toHaveKey('address')
        ->and($business)->not->toHaveKey('aggregateRating')
        ->and($business)->not->toHaveKey('review');
});

it('emits the address once the owner enters one and is not a service-area business', function (): void {
    $company = app(CompanySettings::class);
    $company->is_service_area_business = false;
    $company->address_line = '12 شارع التسعين';
    $company->address_city = 'القاهرة الجديدة';
    $company->save();

    $business = graphOfType(graphsOn('/'), 'HomeAndConstructionBusiness');

    expect($business['address']['@type'] ?? null)->toBe('PostalAddress')
        ->and($business['address']['streetAddress'] ?? null)->toBe('12 شارع التسعين');
});

it('emits no business graph at all while the company has no name', function (): void {
    $company = app(CompanySettings::class);
    $company->name = ['ar' => '', 'en' => ''];
    $company->save();

    // An Organization with no name is a worse signal than no Organization.
    expect(graphOfType(graphsOn('/'), 'HomeAndConstructionBusiness'))->toBeNull();
});

it('names the areas it works in and an international phone, and leaves out hours nobody entered', function (): void {
    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi', 'name' => ['ar' => 'المعادي', 'en' => 'Maadi']]);

    $company = app(CompanySettings::class);
    $company->phones = ['01000000000'];
    $company->working_hours = [];
    $company->save();

    $business = graphOfType(graphsOn('/'), 'HomeAndConstructionBusiness');

    expect($business)->toHaveKey('@id', url('/').'#organization')
        ->and($business)->toHaveKey('telephone', '+201000000000')
        ->and(data_get($business, 'areaServed.*.name'))->toContain('المعادي')
        ->and($business)->not->toHaveKey('openingHoursSpecification');
});

it('offers a price on a service only when one was entered, as a minimum', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'painting', 'starting_price' => null]);

    $graph = graphOfType(graphsOn('/services/painting'), 'Service');
    expect($graph)->not->toHaveKey('offers')
        ->and(data_get($graph, 'provider.@id'))->toBe(url('/').'#organization');

    $service->starting_price = Money::fromPounds(1500);
    $service->price_unit = PriceUnit::SquareMetre;
    $service->save();

    $offer = data_get(graphOfType(graphsOn('/services/painting'), 'Service'), 'offers');
    expect($offer)->toHaveKey('@type', 'Offer')
        ->and($offer)->not->toHaveKey('price')
        ->and($offer)->toHaveKey('priceSpecification.minPrice', '1500.00')
        ->and($offer)->toHaveKey('priceSpecification.priceCurrency', 'EGP')
        ->and($offer)->toHaveKey('priceSpecification.unitText', __('priceUnit.square_metre'));
});

it('points every page at one company, in both languages', function (): void {
    Service::factory()->published()->create(['slug' => 'painting', 'name' => ['ar' => 'دهانات', 'en' => 'Painting']]);
    Area::factory()->active()->create(['slug' => 'maadi', 'name' => ['ar' => 'المعادي', 'en' => 'Maadi']]);
    seed(PageSeeder::class);
    Page::query()->where('key', PageKey::About)->sole()->update([
        'title' => ['ar' => 'من نحن', 'en' => 'About us'],
        'body' => [['type' => BlockType::Paragraph->value, 'data' => ['text' => ['ar' => 'نص', 'en' => 'Text']]]],
        'status' => PublishStatus::Published,
        'published_at' => now(),
    ]);

    $company = url('/').'#organization';

    foreach (['' => 'شركة التشطيبات', '/en' => 'The Finishing Company'] as $prefix => $name) {
        $home = graphsOn($prefix === '' ? '/' : $prefix);

        expect(data_get(graphOfType($home, 'HomeAndConstructionBusiness'), '@id'))->toBe($company)
            ->and(data_get(graphOfType($home, 'WebSite'), 'publisher.@id'))->toBe($company)
            ->and(data_get(graphOfType(graphsOn($prefix.'/services/painting'), 'Service'), 'provider.@id'))->toBe($company);

        foreach (['/areas/maadi' => 'WebPage', '/contact' => 'ContactPage', '/about' => 'AboutPage'] as $path => $type) {
            expect(data_get(graphOfType(graphsOn($prefix.$path), $type), 'about'))
                ->toBe(['@type' => 'HomeAndConstructionBusiness', '@id' => $company, 'name' => $name], $prefix.$path);
        }
    }
});
