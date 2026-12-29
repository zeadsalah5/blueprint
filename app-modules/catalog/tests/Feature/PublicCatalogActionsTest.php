<?php

declare(strict_types=1);

use Finishing\Catalog\Actions\GetActiveRegions;
use Finishing\Catalog\Actions\GetAreaPage;
use Finishing\Catalog\Actions\GetAreasIndex;
use Finishing\Catalog\Actions\GetHomeCatalog;
use Finishing\Catalog\Actions\GetServicePage;
use Finishing\Catalog\Actions\GetServicesIndex;
use Finishing\Catalog\Data\Site\Placeholder;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Brand;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Material;
use Finishing\Catalog\Models\MaterialCategory;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Cairo with two active districts and one that was never switched on.
 *
 * @return array{cairo: Area, maadi: Area, nasr: Area, hidden: Area}
 */
function coverage(): array
{
    $cairo = Area::factory()->active()->create(['slug' => 'cairo', 'name' => ['ar' => 'القاهرة', 'en' => 'Cairo']]);
    $maadi = Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi', 'name' => ['ar' => 'المعادي', 'en' => 'Maadi']]);
    $nasr = Area::factory()->active()->childOf($cairo)->create(['slug' => 'nasr-city', 'name' => ['ar' => 'مدينة نصر', 'en' => 'Nasr City']]);
    $hidden = Area::factory()->childOf($cairo)->create(['slug' => 'hidden', 'name' => ['ar' => 'مخفية', 'en' => 'Hidden']]);

    return compact('cairo', 'maadi', 'nasr', 'hidden');
}

it('returns each active governorate with its active subtree flattened', function (): void {
    $areas = coverage();

    $regions = app(GetActiveRegions::class)->handle('ar');

    expect($regions)->toHaveCount(1)
        ->and($regions[0]->name)->toBe('القاهرة')
        ->and($regions[0]->count())->toBe(2)
        ->and(array_map(fn ($area) => $area->slug, $regions[0]->areas))->toBe(['maadi', 'nasr-city']);
});

it('counts only published services switched on in an area', function (): void {
    $areas = coverage();
    $category = ServiceCategory::factory()->published()->create();

    $published = Service::factory()->published()->create(['service_category_id' => $category->id]);
    $draft = Service::factory()->create(['service_category_id' => $category->id]);
    $inactiveHere = Service::factory()->published()->create(['service_category_id' => $category->id]);

    $areas['maadi']->services()->attach([
        $published->id => ['is_active' => true],
        $draft->id => ['is_active' => true],
        $inactiveHere->id => ['is_active' => false],
    ]);

    $regions = app(GetActiveRegions::class)->handle('ar');

    expect($regions[0]->areas[0]->servicesCount)->toBe(1);
});

it('drops a governorate whose areas are all switched off', function (): void {
    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    Area::factory()->childOf($cairo)->create(['slug' => 'off']);

    expect(app(GetActiveRegions::class)->handle('ar'))->toBe([]);
});

it('groups the published catalogue by category and drops the empty ones', function (): void {
    $full = ServiceCategory::factory()->published()->create(['slug' => 'full', 'sort' => 0]);
    $empty = ServiceCategory::factory()->published()->create(['slug' => 'empty', 'sort' => 1]);
    $draftCategory = ServiceCategory::factory()->create(['slug' => 'draft-category', 'sort' => 2]);

    Service::factory()->published()->create(['service_category_id' => $full->id, 'sort' => 0]);
    Service::factory()->create(['service_category_id' => $full->id, 'sort' => 1]);
    Service::factory()->published()->create(['service_category_id' => $draftCategory->id]);

    $index = app(GetServicesIndex::class)->handle('ar');

    expect($index->groups)->toHaveCount(1)
        ->and($index->groups[0]->slug)->toBe('full')
        ->and($index->groups[0]->count())->toBe(1);
});

it('puts featured services first in the homepage grid and caps it at the composition', function (): void {
    $category = ServiceCategory::factory()->published()->create();

    foreach (range(1, 12) as $n) {
        Service::factory()->published()->create([
            'service_category_id' => $category->id,
            'slug' => "service-{$n}",
            'sort' => $n,
            'is_featured' => $n === 12,
        ]);
    }

    $home = app(GetHomeCatalog::class)->handle('ar');

    expect($home->services)->toHaveCount(GetHomeCatalog::GRID_SLOTS)
        ->and($home->services[0]->slug)->toBe('service-12');
});

it('reads a service page out of its Builder blocks', function (): void {
    $category = ServiceCategory::factory()->published()->create();

    $service = Service::factory()->published()->create([
        'service_category_id' => $category->id,
        'body' => [
            ['type' => 'overview', 'data' => [
                'heading' => ['ar' => 'عنوان', 'en' => 'Heading'],
                'content' => ['ar' => '<p>أولى</p><p>ثانية</p>', 'en' => '<p>First</p>'],
            ]],
            ['type' => 'checklist', 'data' => ['items' => [
                ['text' => ['ar' => 'بند', 'en' => 'Item']],
            ]]],
            ['type' => 'stages', 'data' => ['items' => [
                ['title' => ['ar' => 'مرحلة', 'en' => 'Stage'], 'duration_days' => 4],
                ['title' => ['ar' => 'مرحلة ثانية', 'en' => 'Second'], 'duration_days' => null],
            ]]],
        ],
    ]);

    // FAQs are no longer a Builder block: they are shared rows attached to
    // the service, so the same question can also sit on an area or article.
    $service->faqs()->attach(
        Faq::query()->create([
            'question' => ['ar' => 'س؟', 'en' => 'Q?'],
            'answer' => ['ar' => 'ج', 'en' => 'A'],
        ])->id,
        ['sort' => 0],
    );

    $page = app(GetServicePage::class)->handle($service->refresh(), 'ar');

    expect($page->overviewHeading)->toBe('عنوان')
        ->and($page->overviewParagraphs)->toBe(['أولى', 'ثانية'])
        ->and(array_column($page->checklist, 'text'))->toBe(['بند'])
        ->and($page->stages)->toHaveCount(2)
        ->and($page->stages[0]->durationDays)->toBe(4)
        ->and($page->stages[1]->durationDays)->toBeNull()
        ->and($page->faqs[0]->answer)->toBe('ج');
});

it('numbers stages from their position, not from the stored data', function (): void {
    $service = Service::factory()->published()->create([
        'body' => [['type' => 'stages', 'data' => ['items' => [
            ['title' => ['ar' => 'أ'], 'duration_days' => null],
            ['title' => ['ar' => ''], 'duration_days' => null],
            ['title' => ['ar' => 'ب'], 'duration_days' => null],
        ]]]],
    ]);

    $page = app(GetServicePage::class)->handle($service, 'ar');

    // The blank item is dropped and the numbering closes up: 01, 02 — never a gap.
    expect(array_map(fn ($stage) => $stage->label(), $page->stages))->toBe(['01', '02']);
});

it('builds the material table with an empty cell where nothing is published', function (): void {
    $brand = Brand::query()->create(['slug' => 'b', 'name' => ['ar' => 'ب', 'en' => 'B']]);

    $tiles = MaterialCategory::query()->create([
        'slug' => 'tiles', 'name' => ['ar' => 'بلاط', 'en' => 'Tiles'],
        'default_unit' => 'square_metre', 'is_active' => true, 'sort' => 0,
    ]);

    $economy = Material::query()->create([
        'material_category_id' => $tiles->id, 'brand_id' => $brand->id, 'slug' => 'tile-economy',
        'name' => ['ar' => 'بلاط اقتصادي', 'en' => 'Economy tile'],
        'quality_tier' => QualityTier::Economy, 'unit' => 'square_metre',
        'status' => PublishStatus::Published, 'published_at' => now(), 'sort' => 0,
    ]);

    $service = Service::factory()->published()->create([
        'body' => [['type' => 'materials', 'data' => ['material_ulids' => [$economy->ulid]]]],
    ]);

    $page = app(GetServicePage::class)->handle($service, 'ar');

    expect($page->materialRows)->toHaveCount(1)
        ->and($page->materialRows[0]->category)->toBe('بلاط')
        ->and($page->materialRows[0]->cells[0])->toBe('بلاط اقتصادي')
        // Nothing published at the other three tiers, so three empty cells —
        // not three invented product names.
        ->and($page->materialRows[0]->cells[1])->toBeNull()
        ->and($page->materialRows[0]->cells[3])->toBeNull();
});

it('lists a service only in the areas it is switched on in', function (): void {
    $areas = coverage();
    $category = ServiceCategory::factory()->published()->create();
    $service = Service::factory()->published()->create(['service_category_id' => $category->id]);

    $areas['maadi']->services()->attach($service->id, ['is_active' => true]);
    $areas['nasr']->services()->attach($service->id, ['is_active' => false]);

    $page = app(GetServicePage::class)->handle($service, 'ar');

    expect($page->regions)->toHaveCount(1)
        ->and($page->regions[0]->count())->toBe(1)
        ->and($page->regions[0]->areas[0]->slug)->toBe('maadi');
});

it('marks a service group as available only where it is really switched on', function (): void {
    $areas = coverage();
    $category = ServiceCategory::factory()->published()->create(['name' => ['ar' => 'تشطيبات', 'en' => 'Finishing']]);
    $service = Service::factory()->published()->create(['service_category_id' => $category->id]);

    $areas['maadi']->services()->attach($service->id, ['is_active' => true]);

    $index = app(GetAreasIndex::class)->handle('ar');

    expect($index->matrix)->toHaveCount(1)
        ->and($index->matrix[0]['group'])->toBe('تشطيبات')
        ->and($index->matrix[0]['cells'])->toBe([true]);
});

it('orders an area page by what is switched on there', function (): void {
    $areas = coverage();
    $category = ServiceCategory::factory()->published()->create();

    $on = Service::factory()->published()->create(['service_category_id' => $category->id, 'slug' => 'on', 'sort' => 5]);
    $off = Service::factory()->published()->create(['service_category_id' => $category->id, 'slug' => 'off', 'sort' => 1]);

    $areas['maadi']->services()->attach([
        $on->id => ['is_active' => true],
        $off->id => ['is_active' => false],
    ]);

    $page = app(GetAreaPage::class)->handle($areas['maadi'], 'ar');

    expect(array_map(fn ($service) => $service->slug, $page->services))->toBe(['on', 'off'])
        ->and($page->services[0]->onRequest)->toBeFalse()
        ->and($page->services[1]->onRequest)->toBeTrue()
        ->and($page->area->servicesCount)->toBe(1);
});

it('offers siblings as nearby areas and never the area itself', function (): void {
    $areas = coverage();

    $page = app(GetAreaPage::class)->handle($areas['maadi'], 'ar');

    expect(array_map(fn ($area) => $area->slug, $page->nearby))->toBe(['nasr-city']);
});

it('splits an area intro into paragraphs on blank lines', function (): void {
    $areas = coverage();
    $areas['maadi']->intro = ['ar' => "أولى\n\nثانية\n\n\nثالثة", 'en' => 'One'];
    $areas['maadi']->save();

    $page = app(GetAreaPage::class)->handle($areas['maadi'], 'ar');

    expect($page->lead)->toBe('أولى')
        ->and($page->introParagraphs)->toBe(['ثانية', 'ثالثة']);
});

it('keeps a record on the same placeholder frame between requests', function (): void {
    expect(Placeholder::forSlug('maadi'))->toBe(Placeholder::forSlug('maadi'))
        ->and(Placeholder::forSlug('maadi'))->toMatch('/^v[1-9]$/');
});

it('reads the finishing levels in admin order with their rank', function (): void {
    foreach ([QualityTier::SuperLux, QualityTier::Economy] as $index => $tier) {
        FinishingLevel::query()->create([
            'key' => $tier,
            'name' => ['ar' => $tier->label(), 'en' => $tier->name],
            'slug' => $tier->value,
            'included' => ['ar' => ['بند'], 'en' => ['Item']],
            'is_active' => true,
            'sort' => $index,
        ]);
    }

    $home = app(GetHomeCatalog::class)->handle('ar');

    expect(array_map(fn ($level) => $level->key, $home->levels))->toBe(['super_lux', 'economy'])
        ->and($home->levels[0]->rank)->toBe(4)
        ->and($home->levels[0]->included)->toBe(['بند']);
});
