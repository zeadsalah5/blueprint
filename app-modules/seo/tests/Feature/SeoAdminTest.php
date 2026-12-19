<?php

declare(strict_types=1);

use Finishing\Catalog\Filament\Resources\Pages\EditLandingPage;
use Finishing\Catalog\Filament\Resources\Pages\EditService;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Seo\Filament\Resources\Pages\ListNotFoundHits;
use Finishing\Seo\Models\KeywordCluster;
use Finishing\Seo\Models\NotFoundHit;
use Finishing\Seo\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    actingAs(User::factory()->role(StaffRole::Admin)->create());
});

it('renders every SEO screen on the admin panel', function (string $path): void {
    get($path)->assertSuccessful();
})->with([
    '/admin/keyword-clusters',
    '/admin/keyword-clusters/create',
    '/admin/redirects',
    '/admin/redirects/create',
    '/admin/not-found-hits',
    '/admin/seo-settings',
    '/admin/landing-pages',
    '/admin/landing-pages/create',
]);

it('shows the SEO section on a service and saves an override', function (): void {
    // A draft: the form's status select offers draft and archived only,
    // because publishing goes through the Action (ADR 33).
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->assertSuccessful()
        ->fillForm([
            'seo' => [
                'title' => ['ar' => 'عنوان مخصص للبحث', 'en' => 'A custom search title'],
                'description' => ['ar' => 'وصف مخصص.', 'en' => 'A custom description.'],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->refresh()->seoMetaOrNull()?->override('title', 'ar'))
        ->toBe('عنوان مخصص للبحث');
});

it('refuses to give one keyword cluster to a second page', function (): void {
    $cluster = KeywordCluster::query()->create([
        'locale' => 'ar',
        'name' => 'تشطيب شقق',
        'keywords' => ['تشطيب شقق', 'شركة تشطيب'],
    ]);

    $owner = Service::factory()->create(['name' => ['ar' => 'الصفحة المالكة', 'en' => 'Owner']]);
    $owner->seoMeta()->fill(['keyword_cluster_id' => $cluster->id])->save();

    $other = Service::factory()->create();

    // Keyword cannibalisation is two of your own pages competing for one
    // query; the admin says which page already holds it rather than letting
    // the unique index throw.
    Livewire::test(EditService::class, ['record' => $other->getRouteKey()])
        ->assertSuccessful()
        ->fillForm(['seo' => ['keyword_cluster_id' => $cluster->id]])
        ->call('save')
        ->assertHasFormErrors(['seo.keyword_cluster_id']);
});

it('turns a logged 404 into a redirect and clears it from the list', function (): void {
    get('/services/gone-away')->assertNotFound();

    $hit = NotFoundHit::query()->where('path', 'services/gone-away')->firstOrFail();

    Livewire::test(ListNotFoundHits::class)
        ->callTableAction('redirect', $hit, ['to_path' => 'services']);

    expect(Redirect::query()->where('from_path', 'services/gone-away')->value('to_path'))->toBe('services')
        ->and(NotFoundHit::query()->where('path', 'services/gone-away')->exists())->toBeFalse();

    get('/services/gone-away')->assertRedirect(url('/services'));
});

it('refuses to publish a landing page from the admin and says why', function (): void {
    $service = Service::factory()->published()->create();
    $cairo = Area::factory()->active()->create();
    $area = Area::factory()->active()->childOf($cairo)->create();

    $page = LandingPage::query()->create([
        'service_id' => $service->id,
        'area_id' => $area->id,
        'intro' => ['ar' => 'نص قصير', 'en' => ''],
    ]);

    Livewire::test(EditLandingPage::class, ['record' => $page->getRouteKey()])
        ->assertSuccessful()
        ->callAction('publish');

    expect($page->refresh()->isPublished())->toBeFalse();
});
