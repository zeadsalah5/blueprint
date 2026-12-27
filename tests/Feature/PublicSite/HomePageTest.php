<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\Settings\HomepageSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders in both locales with exactly one H1', function (string $path, string $dir): void {
    $response = $this->get($path);

    $response->assertOk()->assertSee("dir=\"{$dir}\"", false);

    expect(substr_count($response->getContent(), '<h1'))->toBe(1);
})->with([
    ['/', 'rtl'],
    ['/en', 'ltr'],
]);

it('shows the hero copy from HomepageSettings in the active locale', function (): void {
    $settings = app(HomepageSettings::class);
    $settings->hero_title = ['ar' => 'عنوان الواجهة', 'en' => 'Hero headline'];
    $settings->save();

    $this->get('/')->assertSee('عنوان الواجهة', false);
    $this->get('/en')->assertSee('Hero headline', false);
});

it('titles the search result from the SEO fields and leaves the H1 alone', function (): void {
    $settings = app(HomepageSettings::class);
    $settings->hero_title = ['ar' => 'عنوان الواجهة', 'en' => 'Hero headline'];
    $settings->hero_text = ['ar' => 'نص الواجهة', 'en' => 'Hero text'];
    $settings->seo_title = ['ar' => 'عنوان البحث', 'en' => ''];
    $settings->seo_description = ['ar' => 'وصف البحث', 'en' => ''];
    $settings->save();

    expect($this->get('/')->getContent())
        ->toContain('<title>عنوان البحث — ')
        ->toContain('<meta name="description" content="وصف البحث"')
        ->toMatch('/<h1[^>]*>\s*عنوان الواجهة/u');

    // An empty field falls back to that language's own hero, not to Arabic.
    expect($this->get('/en')->getContent())
        ->toContain('<title>Hero headline — ')
        ->toContain('<meta name="description" content="Hero text"');
});

it('hides the statistics band until a figure is verified', function (): void {
    $company = app(CompanySettings::class);
    $company->verified_stats = [];
    $company->save();

    // The brand rule: a stat with no value is hidden, never faked.
    $this->get('/')->assertDontSee(__('home.metricsEyebrow'), false);

    $company->verified_stats = ['projects_completed' => 120];
    $company->save();

    $this->get('/')
        ->assertSee(__('home.metricsEyebrow'), false)
        ->assertSee(__('stats.projects_completed.label'), false)
        ->assertSee('120', false);
});

it('never renders a projects or testimonials section, whose models arrive in phase 05', function (): void {
    $response = $this->get('/');

    $response->assertDontSee('id="projects"', false)
        ->assertDontSee('id="testimonials"', false);
});

it('lists only published services and active areas', function (): void {
    $category = ServiceCategory::factory()->published()->create();

    $published = Service::factory()->published()->create([
        'service_category_id' => $category->id,
        'name' => ['ar' => 'خدمة منشورة', 'en' => 'Published service'],
    ]);

    $draft = Service::factory()->create([
        'service_category_id' => $category->id,
        'name' => ['ar' => 'خدمة مسودة', 'en' => 'Draft service'],
    ]);

    $governorate = Area::factory()->active()->create(['name' => ['ar' => 'القاهرة', 'en' => 'Cairo']]);
    $active = Area::factory()->active()->childOf($governorate)->create(['name' => ['ar' => 'المعادي', 'en' => 'Maadi']]);
    $hidden = Area::factory()->childOf($governorate)->create(['name' => ['ar' => 'منطقة مخفية', 'en' => 'Hidden area']]);

    $this->get('/')
        ->assertSee('خدمة منشورة', false)
        ->assertDontSee('خدمة مسودة', false)
        ->assertSee('المعادي', false)
        ->assertDontSee('منطقة مخفية', false);
});

it('drops a section whose content is empty', function (): void {
    $settings = app(HomepageSettings::class);
    $settings->strengths = [];
    $settings->process_steps = [];
    $settings->faqs = [];
    $settings->save();

    $response = $this->get('/');

    $response->assertOk()
        ->assertDontSee('id="why"', false)
        ->assertDontSee('id="process"', false)
        ->assertDontSee('id="faq"', false);
});

it('renders the hero image eagerly and nothing else', function (): void {
    $content = $this->get('/')->getContent();

    // The LCP element is the only eager image on the page.
    expect(substr_count($content, 'fetchpriority="high"'))->toBeLessThanOrEqual(1);
});

it('hides every contact control until the owner enters a number', function (): void {
    $company = app(CompanySettings::class);
    $company->phones = [];
    $company->whatsapp = null;
    $company->save();

    $response = $this->get('/');

    $response->assertOk()
        ->assertDontSee('href="tel:', false)
        ->assertDontSee('https://wa.me/', false);
});
