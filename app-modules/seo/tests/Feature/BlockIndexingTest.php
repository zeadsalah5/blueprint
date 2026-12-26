<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Service;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Seo\Actions\AllowIndexing;
use Finishing\Seo\Filament\Pages\SeoSettingsPage;
use Finishing\Seo\Settings\SeoSettings;
use Finishing\Seo\Support\Robots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

it('is closed until somebody opens it: pages, files and header', function (): void {
    expect(Robots::allowsIndexing())->toBeFalse()
        ->and(Robots::for(true))->toBe('noindex, nofollow');

    get('/')->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    get('/sitemap.xml')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    get('/no-such-page')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('lets search engines in to read the noindex, and keeps the AI crawlers out', function (): void {
    $txt = get('/robots.txt')->assertOk()->getContent();

    expect($txt)->toContain("User-agent: *\nDisallow:\n")
        ->and($txt)->toEndWith("User-agent: CCBot\nDisallow: /\n")
        ->and($txt)->not->toContain('Sitemap:');
});

it('opens everything at once, and closes it again', function (): void {
    get('/robots.txt');

    app(AllowIndexing::class)->handle(true);

    get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag')->assertSee('content="index, follow', false);
    // The cached file was dropped with it.
    expect(get('/robots.txt')->getContent())->toContain('Sitemap: ')->toContain('Disallow: /admin');
    expect(Activity::query()->where('event', 'seo.indexing_changed')->count())->toBe(1);

    app(AllowIndexing::class)->handle(false);

    get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect(get('/robots.txt')->getContent())->not->toContain('Sitemap: ');
});

it('does not carry the permission to another domain', function (): void {
    config()->set('app.url', 'https://live.test');
    app(AllowIndexing::class)->handle(true);
    expect(Robots::allowsIndexing())->toBeTrue();

    config()->set('app.url', 'https://preview.test');
    expect(Robots::allowsIndexing())->toBeFalse();
});

it('wins over what an editor chose for one page', function (): void {
    $service = Service::factory()->published()->create();
    $service->seoMeta()->fill(['robots' => 'index, follow'])->save();

    get('/services/'.$service->slug)->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('is switched from the crawler settings, which take effect at once', function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
    actingAs(User::factory()->role(StaffRole::Admin)->create());

    Livewire::test(SeoSettingsPage::class)
        ->assertFormSet(['allow_indexing' => false])
        ->fillForm(['allow_indexing' => true])
        ->call('save')->assertHasNoFormErrors();
    expect(Robots::allowsIndexing())->toBeTrue()
        ->and(get('/robots.txt')->getContent())->toContain("User-agent: GPTBot\nAllow: /");

    Livewire::test(SeoSettingsPage::class)
        ->assertFormSet(['allow_indexing' => true])
        ->fillForm(['allow_ai_crawlers' => false])
        ->call('save')->assertHasNoFormErrors();
    expect(app(SeoSettings::class)->indexing_host)->toBe(Robots::host())
        ->and(get('/robots.txt')->getContent())->toContain("User-agent: GPTBot\nDisallow: /");
});
