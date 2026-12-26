<?php

declare(strict_types=1);

use Finishing\Catalog\Actions\PublishService;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Seo\Actions\AllowIndexing;
use Finishing\Seo\Settings\SeoSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();

    $company = app(CompanySettings::class);
    $company->name = ['ar' => 'شركة التشطيبات', 'en' => 'The Finishing Company'];
    $company->save();
});

it('lists published records and excludes drafts', function (): void {
    Service::factory()->published()->create(['slug' => 'published-service']);
    Service::factory()->create(['slug' => 'draft-service']);

    $xml = get('/sitemap-services.xml')->assertOk()->getContent();

    expect($xml)->toContain('/services/published-service')
        ->and($xml)->not->toContain('/services/draft-service');
});

it('lists both locales of a record translated into both', function (): void {
    Service::factory()->published()->create([
        'slug' => 'both',
        'name' => ['ar' => 'خدمة', 'en' => 'Service'],
    ]);

    $xml = get('/sitemap-services.xml')->assertOk()->getContent();

    expect($xml)->toContain('<loc>'.url('/services/both').'</loc>')
        ->and($xml)->toContain('<loc>'.url('/en/services/both').'</loc>')
        ->and($xml)->toContain('hreflang="ar-EG"')
        ->and($xml)->toContain('hreflang="en"');
});

it('lists one locale, with no alternates, for a record translated into one', function (): void {
    Service::factory()->published()->create([
        'slug' => 'arabic-only',
        'name' => ['ar' => 'خدمة بالعربية فقط', 'en' => ''],
    ]);

    $xml = get('/sitemap-services.xml')->assertOk()->getContent();

    expect($xml)->toContain('<loc>'.url('/services/arabic-only').'</loc>')
        ->and($xml)->not->toContain('/en/services/arabic-only');
});

it('excludes an unpublished service x area combo', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'svc']);
    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    $area = Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi']);

    LandingPage::query()->create([
        'service_id' => $service->id,
        'area_id' => $area->id,
        'intro' => ['ar' => 'نص', 'en' => 'Text'],
    ]);

    // "Only published combos are linked or in the sitemap."
    get('/sitemap-landings.xml')->assertNotFound();

    LandingPage::query()->update(['status' => PublishStatus::Published, 'published_at' => now()]);
    Cache::flush();

    expect(get('/sitemap-landings.xml')->assertOk()->getContent())
        ->toContain('/services/svc/maadi');
});

it('404s a sitemap with nothing in it rather than serving an empty file', function (): void {
    // An empty sitemap is an error in Search Console, and the index does not
    // list one.
    get('/sitemap-services.xml')->assertNotFound();
    get('/sitemap-projects.xml')->assertNotFound();

    expect(get('/sitemap.xml')->assertOk()->getContent())
        ->not->toContain('sitemap-services.xml');
});

it('always lists the static pages and the index', function (): void {
    $index = get('/sitemap.xml')->assertOk();

    $index->assertSee('sitemap-pages.xml', false);

    expect(get('/sitemap-pages.xml')->assertOk()->getContent())
        ->toContain('<loc>'.url('/').'</loc>')
        ->toContain('<loc>'.url('/services').'</loc>');
});

it('serves robots.txt from the database and points it at the sitemap', function (): void {
    app(AllowIndexing::class)->handle(true);
    $body = get('/robots.txt')->assertOk()->getContent();

    expect($body)->toContain('Sitemap: '.route('seo.sitemap'))
        ->and($body)->toContain('Disallow: /admin')
        ->and($body)->toContain('User-agent: GPTBot');
});

it('blocks the AI crawlers when the owner turns them off', function (): void {
    app(AllowIndexing::class)->handle(true);
    $settings = app(SeoSettings::class);
    $settings->allow_ai_crawlers = false;
    $settings->save();
    Cache::flush();

    $body = get('/robots.txt')->assertOk()->getContent();

    expect($body)->toContain("User-agent: GPTBot\nDisallow: /");
});

it('generates llms.txt from live data and hides it on request', function (): void {
    Service::factory()->published()->create([
        'slug' => 'apartment-finishing',
        'name' => ['ar' => 'تشطيب شقق', 'en' => 'Apartment finishing'],
    ]);

    $body = get('/llms.txt')->assertOk()->getContent();

    expect($body)->toContain('# شركة التشطيبات')
        ->and($body)->toContain('/services/apartment-finishing')
        ->and($body)->toContain('## Services');

    $settings = app(SeoSettings::class);
    $settings->publish_llms_txt = false;
    $settings->save();
    Cache::flush();

    get('/llms.txt')->assertNotFound();
});

it('drops the cached sitemap when something is published', function (): void {
    $service = Service::factory()->create(['slug' => 'late-arrival']);

    get('/sitemap-services.xml')->assertNotFound();

    app(PublishService::class)->handle($service);

    // No cache flush here on purpose: publishing is what clears it.
    expect(get('/sitemap-services.xml')->assertOk()->getContent())
        ->toContain('/services/late-arrival');
});
