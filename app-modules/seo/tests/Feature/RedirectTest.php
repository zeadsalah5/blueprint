<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Seo\Models\NotFoundHit;
use Finishing\Seo\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

it('writes a 301 in both locales when a slug changes', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'old-slug']);

    $service->slug = 'new-slug';
    $service->save();

    expect(Redirect::query()->pluck('to_path', 'from_path')->all())->toBe([
        'services/old-slug' => 'services/new-slug',
        'en/services/old-slug' => 'en/services/new-slug',
    ]);

    // Built with url() rather than hard-coded: APP_URL differs between this
    // machine and CI, and the assertion is about the path.
    get('/services/old-slug')->assertRedirect(url('/services/new-slug'));
    get('/en/services/old-slug')->assertRedirect(url('/en/services/new-slug'));
});

it('keeps the query string through a redirect', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'old-slug']);
    $service->slug = 'new-slug';
    $service->save();

    // Dropping utm parameters on a redirect loses the attribution for every
    // visit that arrives through an old link.
    get('/services/old-slug?utm_source=whatsapp')
        ->assertRedirect(url('/services/new-slug').'?utm_source=whatsapp');
});

it('leaves one hop after a second rename, not a chain', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'first']);

    $service->slug = 'second';
    $service->save();

    $service->slug = 'third';
    $service->save();

    expect(Redirect::query()->where('from_path', 'services/first')->value('to_path'))
        ->toBe('services/third');
});

it('redirects the landing pages a renamed service takes with it', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'apartment-finishing']);
    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    $area = Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi']);

    LandingPage::query()->create([
        'service_id' => $service->id,
        'area_id' => $area->id,
        'status' => PublishStatus::Published,
        'published_at' => now(),
    ]);

    $service->slug = 'flat-finishing';
    $service->save();

    // The landing page has no slug of its own, so nothing about it changed —
    // but its URL did.
    expect(Redirect::query()->where('from_path', 'services/apartment-finishing/maadi')->value('to_path'))
        ->toBe('services/flat-finishing/maadi');
});

it('counts a 404 that has no redirect', function (): void {
    get('/services/never-existed')->assertNotFound();
    get('/services/never-existed')->assertNotFound();

    $hit = NotFoundHit::query()->where('path', 'services/never-existed')->firstOrFail();

    expect($hit->hits)->toBe(2);
});

it('counts a redirect when it is followed', function (): void {
    Redirect::query()->create([
        'from_path' => 'old/page',
        'to_path' => 'services',
        'status' => 301,
        'source' => Redirect::SOURCE_MANUAL,
    ]);

    get('/old/page')->assertRedirect(url('/services'));

    expect(Redirect::query()->where('from_path', 'old/page')->value('hits'))->toBe(1)
        // A path with a redirect is not a broken link.
        ->and(NotFoundHit::query()->count())->toBe(0);
});

it('ignores a disabled redirect', function (): void {
    Redirect::query()->create([
        'from_path' => 'old/page',
        'to_path' => 'services',
        'status' => 301,
        'source' => Redirect::SOURCE_MANUAL,
        'is_active' => false,
    ]);

    get('/old/page')->assertNotFound();
});

it('writes nothing when a slug is saved unchanged', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'unchanged']);

    $service->name = ['ar' => 'اسم جديد', 'en' => 'New name'];
    $service->save();

    expect(Redirect::query()->count())->toBe(0);
});
