<?php

declare(strict_types=1);

use Finishing\Catalog\Actions\AssessLandingPage;
use Finishing\Catalog\Actions\PublishLandingPage;
use Finishing\Catalog\Exceptions\LandingPageNotReady;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Seo\CatalogLinkSource;
use Finishing\Catalog\Support\Shingles;
use Finishing\Core\Contracts\LocalProjectCount;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Support\NoLocalProjects;
use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Seo\Actions\AllowIndexing;
use Finishing\Seo\Actions\RebuildInternalLinks;
use Finishing\Seo\Models\InternalLink;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

/**
 * A counter standing in for real documented work.
 *
 * The portfolio module binds the real one, so these tests override it to say
 * "there are N projects here" without creating N case studies. The
 * module-missing case has its own test below, which rebinds core's null
 * implementation.
 */
function projectsAvailable(int $count): void
{
    app()->bind(LocalProjectCount::class, fn (): LocalProjectCount => new class($count) implements LocalProjectCount
    {
        public function __construct(private readonly int $count) {}

        public function forAreaAndService(int $areaId, ?int $serviceId = null): int
        {
            return $this->count;
        }

        public function isAvailable(): bool
        {
            return true;
        }
    });
}

/**
 * @param  array<string, mixed>  $attributes
 */
function landing(string $intro = '', array $attributes = []): LandingPage
{
    $service = Service::factory()->published()->create(['slug' => 'apartment-finishing']);
    $cairo = Area::factory()->active()->create(['slug' => 'cairo']);
    $area = Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi']);

    return LandingPage::query()->create(array_merge([
        'service_id' => $service->id,
        'area_id' => $area->id,
        'intro' => ['ar' => $intro, 'en' => ''],
    ], $attributes));
}

/**
 * Which rules a page currently fails, by key.
 *
 * @return list<string>
 */
function failedKeysFor(LandingPage $page): array
{
    $failed = [];

    foreach (app(AssessLandingPage::class)->handle($page) as $result) {
        if (! $result->passed) {
            $failed[] = $result->key;
        }
    }

    return $failed;
}

/** 300+ words that are not a template. */
function localProse(string $seed): string
{
    $words = [];

    for ($i = 1; $i <= 320; $i++) {
        $words[] = $seed.$i;
    }

    return implode(' ', $words);
}

it('refuses to publish while the projects module does not exist', function (): void {
    $page = landing(localProse('كلمة'));

    // The whole phase ships with this check unsatisfiable: a service x area
    // page with no documented work there is the doorway page the rule exists
    // to prevent.
    expect(fn () => app(PublishLandingPage::class)->handle($page))
        ->toThrow(LandingPageNotReady::class);

    expect($page->refresh()->status)->toBe(PublishStatus::Draft);
});

it('counts real documented projects now that the portfolio module exists', function (): void {
    $page = landing(localProse('كلمة'));

    // Nothing documented in Maadi yet: the check fails, and it is a real
    // failure rather than a missing module.
    $project = collect(app(AssessLandingPage::class)->handle($page))->firstWhere('key', 'local_project');

    expect($project?->passed)->toBeFalse()
        ->and($project?->unavailable)->toBeFalse();

    ShowcaseProject::factory()->published()->create([
        'area_id' => $page->area_id,
        'service_id' => $page->service_id,
    ]);

    $project = collect(app(AssessLandingPage::class)->handle($page))->firstWhere('key', 'local_project');

    expect($project?->passed)->toBeTrue();
});

it('says the projects module is missing rather than calling the page thin', function (): void {
    // What a deployment without the portfolio module sees. The distinction
    // matters in the admin: "write more" is wrong advice when the problem is
    // that there is nowhere to record the work.
    app()->bind(LocalProjectCount::class, NoLocalProjects::class);

    $results = app(AssessLandingPage::class)->handle(landing(localProse('كلمة')));

    $project = collect($results)->firstWhere('key', 'local_project');

    expect($project)->not->toBeNull()
        ->and($project?->passed)->toBeFalse()
        ->and($project?->unavailable)->toBeTrue();
});

it('refuses a page under 300 words', function (): void {
    projectsAvailable(1);

    $page = landing('كلمة واحدة فقط');

    expect(fn () => app(PublishLandingPage::class)->handle($page))
        ->toThrow(
            LandingPageNotReady::class,
            null,
            'a three-word page must not publish',
        );

    expect(failedKeysFor($page))->toContain('words');
});

it('refuses a page copied from another with the area name swapped', function (): void {
    projectsAvailable(1);

    $template = str_repeat('تشطيب الشقق في المنطقة يبدأ بمعاينة دقيقة ثم عرض سعر مفصل ثم تنفيذ على مراحل. ', 20);

    $first = landing(str_replace('المنطقة', 'المعادي', $template));
    app(PublishLandingPage::class)->handle($first);

    $governorate = Area::query()->whereKey($first->area?->parent_id)->firstOrFail();

    $second = LandingPage::query()->create([
        'service_id' => $first->service_id,
        'area_id' => Area::factory()->active()->childOf($governorate)->create(['slug' => 'nasr-city'])->id,
        'intro' => ['ar' => str_replace('المنطقة', 'مدينة نصر', $template), 'en' => ''],
    ]);

    expect(fn () => app(PublishLandingPage::class)->handle($second))
        ->toThrow(LandingPageNotReady::class);

    expect(failedKeysFor($second))->toContain('similarity');
});

it('publishes a page that meets every rule', function (): void {
    projectsAvailable(2);

    $page = landing(localProse('محلي'));

    app(PublishLandingPage::class)->handle($page);

    $page->refresh();

    expect($page->status)->toBe(PublishStatus::Published)
        ->and($page->published_at)->not->toBeNull();
});

it('stores what the similarity check measured', function (): void {
    $page = landing(localProse('كلمة'));

    app(AssessLandingPage::class)->handle($page);

    $page->refresh();

    expect($page->similarity_percent)->toBe(0)
        ->and($page->checked_at)->not->toBeNull();
});

it('serves a published page and 404s an unpublished one', function (): void {
    projectsAvailable(1);

    $page = landing(localProse('محلي'));

    get('/services/apartment-finishing/maadi')->assertNotFound();

    app(PublishLandingPage::class)->handle($page);

    get('/services/apartment-finishing/maadi')->assertOk();
    get('/en/services/apartment-finishing/maadi')->assertOk();
});

it('renders exactly one H1 on the landing page', function (): void {
    projectsAvailable(1);
    app(PublishLandingPage::class)->handle(landing(localProse('محلي')));

    $html = (string) get('/services/apartment-finishing/maadi')->assertOk()->content();

    expect(substr_count($html, '<h1'))->toBe(1);
});

it('counts three-word overlap, not character difference', function (): void {
    // The failure mode this guards against: a page copied wholesale with one
    // noun changed, which looks different to a string comparison.
    $template = str_repeat(
        'نبدأ بمعاينة الوحدة وتسجيل المقاسات ثم نكتب عرض سعر مفصلا بكل البنود والخامات والمدة قبل أن يبدأ أي عمل على الموقع. ',
        20,
    );

    // One noun changed in a page of 400 words: a string comparison sees two
    // different texts, and the shingles see one page twice.
    expect(Shingles::similarity(
        str_replace('الوحدة', 'الشقة', $template),
        str_replace('الوحدة', 'الفيلا', $template),
    ))->toBeGreaterThan(LandingPage::MAXIMUM_SIMILARITY);

    expect(Shingles::similarity($template, 'نص مختلف تماما عن الأول بكل الكلمات'))->toBe(0);
});

it('links a service to its areas and to its landing pages', function (): void {
    projectsAvailable(1);

    $page = landing(localProse('محلي'));
    $page->area?->services()->attach($page->service_id, ['is_active' => true]);

    app(PublishLandingPage::class)->handle($page);

    app(RebuildInternalLinks::class)->handle();

    expect(InternalLink::query()->where('context', CatalogLinkSource::SERVICE_TO_AREA)->count())->toBe(1)
        ->and(InternalLink::query()->where('context', CatalogLinkSource::AREA_TO_SERVICE)->count())->toBe(1)
        ->and(InternalLink::query()->where('context', CatalogLinkSource::SERVICE_TO_LANDING)->count())->toBe(1);
});

it('replaces generated links but keeps a hand-written one', function (): void {
    $page = landing(localProse('محلي'));

    InternalLink::query()->create([
        'source_type' => Service::class,
        'source_id' => $page->service_id,
        'target_type' => Area::class,
        'target_id' => $page->area_id,
        'context' => 'editor-pick',
        'is_generated' => false,
    ]);

    app(RebuildInternalLinks::class)->handle();

    expect(InternalLink::query()->where('is_generated', false)->count())->toBe(1);
});

it('does not let a locale with no intro of its own say index', function (): void {
    app(AllowIndexing::class)->handle(true);
    projectsAvailable(1);

    $page = landing(localProse('كلمة'));

    app(PublishLandingPage::class)->handle($page);

    expect($page->refresh()->isSeoIndexable())->toBeTrue();

    // The slugs `landing()` creates.
    $service = 'apartment-finishing';
    $area = 'maadi';

    // Arabic carries the prose the page was published on.
    expect(get("/services/{$service}/{$area}")->assertOk()->content())
        ->toContain('robots" content="index');

    // English has none of it. The URL still serves, but a landing page with
    // no local content in this language is the doorway page the SEO rules
    // forbid indexing — it is an unpublished combo for this locale.
    expect(get("/en/services/{$service}/{$area}")->assertOk()->content())
        ->toContain('robots" content="noindex');
});

it('indexes both locales when the editor wrote both intros', function (): void {
    app(AllowIndexing::class)->handle(true);
    projectsAvailable(1);

    $page = landing(localProse('كلمة'));
    $page->setTranslation('intro', 'en', localProse('word'))->save();

    app(PublishLandingPage::class)->handle($page);

    $service = 'apartment-finishing';
    $area = 'maadi';

    foreach (["/services/{$service}/{$area}", "/en/services/{$service}/{$area}"] as $url) {
        expect(get($url)->assertOk()->content())->toContain('robots" content="index');
    }
});
