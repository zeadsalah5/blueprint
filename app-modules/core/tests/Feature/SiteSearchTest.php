<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Core\Contracts\SearchEngine;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Models\SearchDocument;
use Finishing\Core\Search\SearchType;
use Finishing\Portfolio\Models\ShowcaseProject;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

/**
 * One published record of each searchable kind, all sharing the word
 * "تشطيب" in Arabic and "finishing" in English.
 *
 * @return array{service: Service, area: Area, post: Post, project: ShowcaseProject}
 */
function searchableFixtures(): array
{
    $service = Service::factory()->published()->create([
        'slug' => 'apartment-finishing',
        'name' => ['ar' => 'تشطيب شقق', 'en' => 'Apartment finishing'],
    ]);

    $area = Area::factory()->active()->create([
        'slug' => 'maadi',
        'name' => ['ar' => 'المعادي تشطيب', 'en' => 'Maadi finishing'],
    ]);

    $post = Post::factory()->published()->create([
        'post_category_id' => PostCategory::factory()->create(['slug' => 'guides'])->id,
        'slug' => 'finishing-guide',
        'title' => ['ar' => 'دليل تشطيب', 'en' => 'A finishing guide'],
    ]);

    $project = ShowcaseProject::factory()->published()->create([
        'area_id' => $area->id,
        'service_id' => $service->id,
        'slug' => 'a-finished-flat',
        'title' => ['ar' => 'شقة تشطيب كامل', 'en' => 'A fully finishing flat'],
    ]);

    return compact('service', 'area', 'post', 'project');
}

it('groups results by type with a count for each, in Arabic', function (): void {
    searchableFixtures();

    $results = app(SearchEngine::class)->search('تشطيب', 'ar');

    expect($results->total)->toBe(4)
        ->and($results->countOf(SearchType::Service))->toBe(1)
        ->and($results->countOf(SearchType::Area))->toBe(1)
        ->and($results->countOf(SearchType::Article))->toBe(1)
        ->and($results->countOf(SearchType::Project))->toBe(1);

    foreach (SearchType::cases() as $type) {
        expect($results->ofType($type))->toHaveCount(1);
    }
});

it('groups results by type with a count for each, in English', function (): void {
    searchableFixtures();

    $results = app(SearchEngine::class)->search('finishing', 'en');

    expect($results->total)->toBe(4)
        ->and($results->countOf(SearchType::Service))->toBe(1)
        ->and($results->countOf(SearchType::Area))->toBe(1)
        ->and($results->countOf(SearchType::Article))->toBe(1)
        ->and($results->countOf(SearchType::Project))->toBe(1);
});

it('keeps each locale to its own documents', function (): void {
    searchableFixtures();

    // The Arabic word must not match the English index, nor the JSON keys of
    // a translatable column — the reason this engine exists at all.
    expect(app(SearchEngine::class)->search('تشطيب', 'en')->total)->toBe(0)
        ->and(app(SearchEngine::class)->search('finishing', 'ar')->total)->toBe(0);
});

it('serves the grouped search page in both locales, always noindex', function (): void {
    searchableFixtures();

    $arabic = get('/search?q=تشطيب')->assertOk()->content();

    expect($arabic)
        ->toContain('تشطيب شقق')
        ->toContain('دليل تشطيب')
        ->toContain(__('search.type.service', [], 'ar'))
        // An internal search page is never indexed, query or no query.
        ->toContain('robots" content="noindex');

    $english = get('/en/search?q=finishing')->assertOk()->content();

    expect($english)
        ->toContain('Apartment finishing')
        ->toContain('A finishing guide')
        ->toContain('robots" content="noindex');

    expect(get('/search')->assertOk()->content())
        ->toContain('robots" content="noindex');
});

it('restricts the results to one type when a tab is chosen', function (): void {
    searchableFixtures();

    $results = app(SearchEngine::class)->search('تشطيب', 'ar', SearchType::Article);

    // The counts still describe the whole result set, because the tabs show
    // them; only the hits are narrowed.
    expect($results->total)->toBe(4)
        ->and($results->hits)->toHaveCount(1)
        ->and($results->ofType(SearchType::Article))->toHaveCount(1)
        ->and($results->ofType(SearchType::Service))->toHaveCount(0);
});

it('keeps a draft record out of the index', function (): void {
    $draft = Service::factory()->create([
        'slug' => 'draft-service',
        'name' => ['ar' => 'خدمة تشطيب مسودة', 'en' => 'A draft finishing service'],
    ]);

    expect($draft->isSeoIndexable())->toBeFalse();

    expect(SearchDocument::query()->where('searchable_id', $draft->id)
        ->where('searchable_type', $draft->getMorphClass())->count())->toBe(0);

    expect(app(SearchEngine::class)->search('تشطيب', 'ar')->total)->toBe(0);
});

it('removes a record from the index when it is unpublished', function (): void {
    $service = Service::factory()->published()->create([
        'slug' => 'retiring',
        'name' => ['ar' => 'خدمة تشطيب', 'en' => 'A finishing service'],
    ]);

    expect(app(SearchEngine::class)->search('تشطيب', 'ar')->total)->toBe(1);

    $service->update(['status' => PublishStatus::Draft]);

    // Unpublishing has to reach the index, or the search box keeps offering
    // a page that now 404s.
    expect(app(SearchEngine::class)->search('تشطيب', 'ar')->total)->toBe(0);
});

it('ignores a query too short to be meaningful', function (): void {
    searchableFixtures();

    // One character matches most of the index; the page shows the prompt
    // rather than a thousand rows.
    expect(app(SearchEngine::class)->search('ت', 'ar')->total)->toBe(0)
        ->and(app(SearchEngine::class)->search('', 'ar')->total)->toBe(0);
});
