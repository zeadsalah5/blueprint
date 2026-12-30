<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Support\LocalisedList;
use Finishing\Seo\Actions\AllowIndexing;
use Finishing\Seo\Support\Robots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    app(AllowIndexing::class)->handle(true);
});

/** @param array<string, string> $heading */
function paintingService(array $heading): Service
{
    return Service::factory()->published()->create([
        'slug' => 'painting',
        'name' => ['ar' => 'دهانات', 'en' => 'Painting'],
        'summary' => ['ar' => 'دهانات داخلية', 'en' => 'Interior painting'],
        'body' => [['type' => 'overview', 'data' => ['heading' => $heading]]],
    ]);
}

it('closes an English service page whose text is still Arabic, and only that page', function (): void {
    $service = paintingService(['ar' => 'دهان الشقة']);
    $service->seo()->create(['robots' => Robots::INDEX]);

    get('/en/services/painting')->assertOk()
        ->assertSee('content="noindex, follow"', false)
        ->assertDontSee('rel="alternate" hreflang', false)
        // A visitor can still go back to the same page in Arabic.
        ->assertSee('href="'.url('/services/painting').'"', false);

    get('/services/painting')->assertOk()
        ->assertSee('content="index, follow', false)
        ->assertDontSee('rel="alternate" hreflang', false);

    $sitemap = (string) get('/sitemap-services.xml')->content();

    expect($sitemap)->toContain('/services/painting')
        ->and($sitemap)->not->toContain('/en/services/painting');
});

it('opens the English service page once every text has its translation', function (): void {
    paintingService(['ar' => 'دهان الشقة', 'en' => 'Painting a flat']);

    get('/en/services/painting')->assertOk()
        ->assertSee('content="index, follow', false)
        ->assertSee('rel="alternate" hreflang="ar-EG"', false);

    expect((string) get('/sitemap-services.xml')->content())->toContain('/en/services/painting');
});

it('closes an English area page that has no text of its own', function (): void {
    $area = Area::factory()->active()->create([
        'slug' => 'dokki',
        'name' => ['ar' => 'الدقي', 'en' => 'Dokki'],
        'intro' => ['ar' => 'عمارات قديمة وشقق واسعة.'],
    ]);

    get('/en/areas/dokki')->assertOk()->assertSee('content="noindex, follow"', false);
    expect((string) get('/sitemap-areas.xml')->content())->not->toContain('/en/areas/dokki');

    $area->setTranslation('intro', 'en', 'Older buildings and large flats.')->save();
    Cache::flush();

    get('/en/areas/dokki')->assertOk()->assertSee('content="index, follow', false);
    expect((string) get('/sitemap-areas.xml')->content())->toContain('/en/areas/dokki');
});

it('names the work as well as the place in an area title and heading', function (string $path, string $title): void {
    Area::factory()->active()->create(['slug' => 'dokki', 'name' => ['ar' => 'الدقي', 'en' => 'Dokki']]);

    $html = (string) get($path)->assertOk()->content();
    preg_match('#<h1[^>]*>(.*?)</h1>#s', $html, $heading);

    expect($html)->toContain('<title>'.$title.' — ')
        ->and(trim((string) preg_replace('/\s+/', ' ', strip_tags($heading[1] ?? ''))))->toBe($title);
})->with([
    ['/areas/dokki', 'تشطيب شقق وفلل في الدقي'],
    ['/en/areas/dokki', 'Apartment and villa finishing in Dokki'],
]);

it('reads both shapes of translated data', function (array $data, bool $speaks): void {
    expect(LocalisedList::speaks($data, 'en'))->toBe($speaks);
})->with([
    'nothing written' => [[], true],
    'nested pair' => [[['title' => ['ar' => 'أ', 'en' => 'A']]], true],
    'nested gap' => [[['title' => ['ar' => 'أ', 'en' => ' ']]], false],
    'emptied editor' => [['ar' => '<p></p>'], true],
    'flat pair' => [[['title_ar' => 'أ', 'title_en' => 'A']], true],
    'flat gap' => [[['title_ar' => 'أ']], false],
]);
