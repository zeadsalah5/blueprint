<?php

declare(strict_types=1);

use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Seo\Actions\AllowIndexing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // The sitemap is cached for an hour; a stale copy would make these
    // assertions pass or fail for the wrong reason.
    Cache::flush();
});

it('serves the blog home in both locales', function (): void {
    $category = PostCategory::factory()->create(['slug' => 'guides']);

    Post::factory()->published()->create([
        'post_category_id' => $category->id,
        'slug' => 'a-guide',
        'title' => ['ar' => 'دليل التشطيب', 'en' => 'A finishing guide'],
    ]);

    expect(get('/blog')->assertOk()->content())->toContain('دليل التشطيب');
    expect(get('/en/blog')->assertOk()->content())->toContain('A finishing guide');
});

it('marks a searched blog listing noindex and keeps its canonical clean', function (): void {
    app(AllowIndexing::class)->handle(true);
    $category = PostCategory::factory()->create(['slug' => 'searched']);

    Post::factory()->published()->create([
        'post_category_id' => $category->id,
        'slug' => 'findable',
    ]);

    expect(get('/blog')->assertOk()->content())
        ->toContain('robots" content="index');

    $searched = get('/blog?q=تشطيب')->assertOk()->content();

    // A searched listing is a filtered listing: one of the noindex cases the
    // SEO rules name, with the canonical pointing back at the whole set.
    expect($searched)
        ->toContain('robots" content="noindex')
        ->toContain('rel="canonical" href="'.url('/blog').'"');
});

it('serves a category that has published articles', function (): void {
    $category = PostCategory::factory()->create([
        'slug' => 'costs',
        'name' => ['ar' => 'التكاليف', 'en' => 'Costs'],
    ]);

    Post::factory()->published()->create([
        'post_category_id' => $category->id,
        'slug' => 'a-cost-article',
        'title' => ['ar' => 'تكلفة التشطيب', 'en' => 'The cost of finishing'],
    ]);

    expect(get('/blog/category/costs')->assertOk()->content())
        ->toContain('تكلفة التشطيب');

    expect(get('/en/blog/category/costs')->assertOk()->content())
        ->toContain('The cost of finishing');
});

it('404s a category with nothing published in it and keeps it out of the sitemap', function (): void {
    $empty = PostCategory::factory()->create([
        'slug' => 'empty-category',
        'name' => ['ar' => 'تصنيف فارغ', 'en' => 'Empty category'],
    ]);

    // A draft in it is not enough: the page would be a heading and no list.
    Post::factory()->create([
        'post_category_id' => $empty->id,
        'slug' => 'a-draft-in-it',
    ]);

    expect($empty->isSeoIndexable())->toBeFalse();

    get('/blog/category/empty-category')->assertNotFound();
    get('/en/blog/category/empty-category')->assertNotFound();

    // And a crawler is never pointed at it in the first place.
    $filled = PostCategory::factory()->create(['slug' => 'filled-category']);
    Post::factory()->published()->create([
        'post_category_id' => $filled->id,
        'slug' => 'a-published-one',
    ]);

    $xml = get('/sitemap-blog-categories.xml')->assertOk()->content();

    expect($xml)
        ->toContain('/blog/category/filled-category')
        ->and($xml)->not->toContain('/blog/category/empty-category');
});

it('404s an inactive category even when it has published articles', function (): void {
    $category = PostCategory::factory()->inactive()->create(['slug' => 'retired']);

    Post::factory()->published()->create([
        'post_category_id' => $category->id,
        'slug' => 'still-published',
    ]);

    // The article itself stays reachable; only the category page retires.
    get('/blog/category/retired')->assertNotFound();
    get('/blog/still-published')->assertOk();
});

it('lists every non-empty sitemap type in the sitemap index', function (): void {
    $category = PostCategory::factory()->create(['slug' => 'indexed']);
    Post::factory()->published()->create([
        'post_category_id' => $category->id,
        'slug' => 'an-indexed-article',
    ]);

    $index = get('/sitemap.xml')->assertOk()->content();

    expect($index)
        ->toContain('sitemap-posts.xml')
        ->toContain('sitemap-blog-categories.xml');

    // Every URL the index advertises has to actually serve, or Search
    // Console reports the whole index as broken.
    preg_match_all('#<loc>([^<]+)</loc>#', $index, $matches);

    expect($matches[1])->not->toBeEmpty();

    foreach ($matches[1] as $url) {
        $path = parse_url(html_entity_decode($url), PHP_URL_PATH);

        expect($path)->toBeString();

        get((string) $path)->assertOk();
    }
});
