<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves Arabic at the root and English under /en', function (): void {
    $this->get('/')->assertOk()->assertSee('lang="ar-EG"', false)->assertSee('dir="rtl"', false);
    $this->get('/en')->assertOk()->assertSee('lang="en"', false)->assertSee('dir="ltr"', false);
});

it('keeps the locale out of the Arabic URLs', function (): void {
    expect(lroute('services.index', [], 'ar'))->toEndWith('/services')
        ->and(lroute('services.index', [], 'en'))->toEndWith('/en/services');
});

it('shares one slug across both locales', function (): void {
    // ADR 26: the path segment is the same record in either language.
    $service = Service::factory()->published()->create(['slug' => 'apartment-finishing']);

    $this->get('/services/apartment-finishing')->assertOk();
    $this->get('/en/services/apartment-finishing')->assertOk();

    expect($service->slug)->toBe('apartment-finishing');
});

it('publishes an hreflang pair only when both translations exist', function (): void {
    $category = ServiceCategory::factory()->published()->create();

    $both = Service::factory()->published()->create([
        'service_category_id' => $category->id,
        'slug' => 'both-languages',
        'name' => ['ar' => 'خدمة', 'en' => 'Service'],
    ]);

    $arabicOnly = Service::factory()->published()->create([
        'service_category_id' => $category->id,
        'slug' => 'arabic-only',
        'name' => ['ar' => 'خدمة بالعربية فقط', 'en' => ''],
    ]);

    // The <link rel="alternate"> tags specifically: the language switch in the
    // header carries hreflang too, and it is not an alternate for this page.
    $this->get("/services/{$both->slug}")
        ->assertSee('<link rel="alternate" hreflang="ar-EG"', false)
        ->assertSee('<link rel="alternate" hreflang="en"', false);

    // One language is not a pair: an alternate here would advertise an English
    // URL that serves Arabic text.
    $this->get("/services/{$arabicOnly->slug}")
        ->assertDontSee('<link rel="alternate"', false);
});

it('always pairs the index pages, which exist in both languages by definition', function (): void {
    foreach (['/', '/services', '/areas'] as $path) {
        $this->get($path)
            ->assertSee('<link rel="alternate" hreflang="ar-EG"', false)
            ->assertSee('<link rel="alternate" hreflang="en"', false)
            ->assertSee('<link rel="alternate" hreflang="x-default"', false);
    }
});

it('404s an unpublished service and an inactive area', function (): void {
    $draft = Service::factory()->create(['slug' => 'still-a-draft']);
    $inactive = Area::factory()->create(['slug' => 'not-switched-on']);

    $this->get("/services/{$draft->slug}")->assertNotFound();
    $this->get("/areas/{$inactive->slug}")->assertNotFound();
    $this->get("/en/services/{$draft->slug}")->assertNotFound();
});

it('translates the enum labels the public site prints', function (): void {
    // The admin is Arabic-only and the enums' own label() is its wording; a
    // public page has two languages, so its labels come from lang/*.json.
    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    Area::factory()->active()->childOf($cairo)->create([
        'slug' => 'maadi',
        'name' => ['ar' => 'المعادي', 'en' => 'Maadi'],
    ]);

    $this->get('/en/areas/maadi')
        ->assertOk()
        ->assertSee('City', false)
        ->assertDontSee('مدينة', false);

    $this->get('/areas/maadi')
        ->assertOk()
        ->assertSee('مدينة', false);
});
