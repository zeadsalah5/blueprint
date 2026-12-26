<?php

declare(strict_types=1);

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Portfolio\Actions\GetFeaturedWork;
use Finishing\Portfolio\Actions\GetProjectsIndex;
use Finishing\Portfolio\Data\ProjectFilters;
use Finishing\Portfolio\Enums\ProjectStage;
use Finishing\Portfolio\Models\ShowcaseImage;
use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Portfolio\Models\Testimonial;
use Finishing\Seo\Actions\AllowIndexing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

/**
 * A published project in Maadi, under Cairo.
 *
 * @param  array<string, mixed>  $attributes
 */
function projectInMaadi(array $attributes = []): ShowcaseProject
{
    $cairo = Area::query()->where('slug', 'cairo')->first()
        ?? Area::factory()->active()->create(['slug' => 'cairo']);

    $maadi = Area::query()->where('slug', 'maadi')->first()
        ?? Area::factory()->active()->childOf($cairo)->create(['slug' => 'maadi']);

    $service = Service::query()->where('slug', 'apartment-finishing')->first()
        ?? Service::factory()->published()->create(['slug' => 'apartment-finishing']);

    return ShowcaseProject::factory()->published()->create(array_merge([
        'area_id' => $maadi->id,
        'service_id' => $service->id,
    ], $attributes));
}

it('serves a published case study and 404s a draft one', function (): void {
    $project = projectInMaadi(['slug' => 'a-published-project']);

    get('/projects/a-published-project')->assertOk();
    get('/en/projects/a-published-project')->assertOk();

    $draft = ShowcaseProject::factory()->create([
        'area_id' => $project->area_id,
        'service_id' => $project->service_id,
        'slug' => 'a-draft-project',
    ]);

    expect($draft->isPublished())->toBeFalse();

    get('/projects/a-draft-project')->assertNotFound();
});

it('filters the listing from the query string and marks a filtered page noindex', function (): void {
    app(AllowIndexing::class)->handle(true);
    projectInMaadi(['slug' => 'an-apartment', 'property_type' => PropertyType::Apartment]);
    projectInMaadi(['slug' => 'a-villa', 'property_type' => PropertyType::Villa]);

    $all = get('/projects')->assertOk();
    expect($all->getContent())->toContain('robots" content="index');

    $filtered = get('/projects?type=villa')->assertOk()->content();

    expect($filtered)
        // A filtered listing is one of the noindex cases the SEO rules name,
        // and its canonical points back at the whole set.
        ->toContain('robots" content="noindex')
        ->toContain('rel="canonical" href="'.url('/projects').'"');

    $index = app(GetProjectsIndex::class)->handle(
        ProjectFilters::fromRequest(Request::create('/projects', 'GET', ['type' => 'villa'])),
        'ar',
    );

    expect($index->projects->total())->toBe(1)
        ->and($index->projects->items())->toHaveCount(1);
});

it('offers only filters that have published work behind them', function (): void {
    projectInMaadi(['slug' => 'only-an-apartment', 'property_type' => PropertyType::Apartment]);

    $index = app(GetProjectsIndex::class)->handle(
        ProjectFilters::fromRequest(Request::create('/projects')),
        'ar',
    );

    // Offering "فيلا" with no villa documented would send every visitor who
    // picks it to an empty page.
    expect(array_keys($index->optionsFor('type')))->toBe([PropertyType::Apartment->value]);
});

it('counts a district project for its governorate', function (): void {
    $project = projectInMaadi(['slug' => 'in-maadi']);
    $cairo = Area::query()->where('slug', 'cairo')->firstOrFail();

    $work = app(GetFeaturedWork::class);

    expect($work->inArea($project->area_id, 'ar'))->toHaveCount(1)
        ->and($work->inArea($cairo->id, 'ar'))->toHaveCount(1);
});

it('never renders a testimonial without both approval and consent', function (): void {
    $project = projectInMaadi(['slug' => 'with-quotes']);

    $unapproved = Testimonial::factory()->create([
        'projects_showcase_id' => $project->id,
        'body' => ['ar' => 'رأي غير معتمد', 'en' => 'Unapproved'],
    ]);

    $noConsent = Testimonial::factory()->create([
        'projects_showcase_id' => $project->id,
        'is_approved' => true,
        'body' => ['ar' => 'رأي بلا موافقة', 'en' => 'No consent'],
    ]);

    expect($unapproved->isPublishable())->toBeFalse()
        ->and($noConsent->isPublishable())->toBeFalse();

    $page = get('/projects/with-quotes')->assertOk()->content();

    expect($page)->not->toContain('رأي غير معتمد');
    expect($page)->not->toContain('رأي بلا موافقة');
    // And nothing of them reaches the structured data either.
    expect($page)->not->toContain('"@type":"Review"');

    $good = Testimonial::factory()->publishable()->create([
        'projects_showcase_id' => $project->id,
        'body' => ['ar' => 'رأي معتمد وموافَق عليه', 'en' => 'Approved and consented'],
    ]);

    expect($good->isPublishable())->toBeTrue()
        ->and($good->consent_recorded_at)->not->toBeNull();

    expect(get('/projects/with-quotes')->assertOk()->content())
        ->toContain('رأي معتمد وموافَق عليه')
        ->toContain('"@type":"Review"');
});

it('clears the consent date when consent is withdrawn', function (): void {
    $quote = Testimonial::factory()->publishable()->create();

    expect($quote->consent_recorded_at)->not->toBeNull();

    $quote->update(['has_consent' => false]);

    expect($quote->refresh()->consent_recorded_at)->toBeNull()
        ->and($quote->isPublishable())->toBeFalse();
});

it('shows a stage with no photographs as empty rather than hiding it', function (): void {
    $project = projectInMaadi(['slug' => 'half-documented']);

    ShowcaseImage::factory()->stage(ProjectStage::After)->create([
        'projects_showcase_id' => $project->id,
    ]);

    $page = get('/projects/half-documented')->assertOk()->content();

    // All three tabs are drawn; the undocumented ones say so. Hiding them
    // would make a half-documented project look complete.
    expect($page)
        ->toContain(__('project.stage.before'))
        ->toContain(__('project.stage.during'))
        ->toContain(__('project.soon'));
});

it('keeps the mobile filter sheet out of the filter bar\'s form', function (): void {
    projectInMaadi(['slug' => 'filterable', 'property_type' => PropertyType::Apartment]);

    $page = get('/projects')->assertOk()->content();

    $bar = strpos($page, 'data-project-filters');
    $sheet = strpos($page, 'data-filters-sheet');

    expect($bar)->not->toBeFalse()
        ->and($sheet)->not->toBeFalse();

    // The sheet holds a radio named `type` and the bar holds a select named
    // `type`. In one form a hidden control is still submitted, so every
    // filter would go out twice and PHP would keep the last — the sheet's
    // empty "any" — wiping whatever the visitor picked on the desktop bar.
    // So the bar's form must close before the sheet begins.
    $closes = strpos($page, '</form>', (int) $bar);

    expect($closes)->not->toBeFalse()
        ->and($closes)->toBeLessThan((int) $sheet);
});
