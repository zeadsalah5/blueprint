<?php

declare(strict_types=1);

use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Content\Support\ArticleBody;
use Finishing\Core\Models\Faq;
use Finishing\Core\Support\Icons;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

/**
 * A body with two levels of heading, one of them repeated, so the anchor
 * counter is exercised rather than assumed.
 *
 * @return array<int, array<string, mixed>>
 */
function articleBody(): array
{
    return [
        ['type' => 'lead', 'data' => ['text' => ['ar' => 'كم تكلفة تشطيب شقة في القاهرة؟', 'en' => 'What does finishing an apartment in Cairo cost?']]],
        ['type' => 'h2', 'data' => ['text' => ['ar' => 'عوامل التكلفة', 'en' => 'What drives the cost']]],
        ['type' => 'p', 'data' => ['text' => ['ar' => 'المساحة ومستوى التشطيب هما أكبر عاملين.', 'en' => 'Area and finishing level dominate.']]],
        ['type' => 'h3', 'data' => ['text' => ['ar' => 'المساحة', 'en' => 'Area']]],
        ['type' => 'p', 'data' => ['text' => ['ar' => 'التكلفة تقاس بالمتر المربع.', 'en' => 'Cost is measured per square metre.']]],
        // The same wording twice: the TOC and the body must agree on the
        // "-2" suffix, which is the only thing keeping the second link live.
        ['type' => 'h2', 'data' => ['text' => ['ar' => 'عوامل التكلفة', 'en' => 'What drives the cost']]],
        ['type' => 'p', 'data' => ['text' => ['ar' => 'فقرة أخرى.', 'en' => 'Another paragraph.']]],
    ];
}

/**
 * A published article in a category that is active.
 *
 * @param  array<string, mixed>  $attributes
 */
function publishedArticle(array $attributes = []): Post
{
    $category = PostCategory::query()->where('slug', 'costs')->first()
        ?? PostCategory::factory()->create([
            'slug' => 'costs',
            'name' => ['ar' => 'التكاليف', 'en' => 'Costs'],
        ]);

    return Post::factory()->published()->create(array_merge([
        'post_category_id' => $category->id,
        'body' => articleBody(),
    ], $attributes));
}

it('serves a published article in both locales and 404s a draft', function (): void {
    publishedArticle(['slug' => 'apartment-finishing-cost']);

    get('/blog/apartment-finishing-cost')->assertOk();
    get('/en/blog/apartment-finishing-cost')->assertOk();

    $draft = Post::factory()->create([
        'post_category_id' => PostCategory::query()->where('slug', 'costs')->firstOrFail()->id,
        'slug' => 'not-yet-published',
    ]);

    expect($draft->isPublished())->toBeFalse();

    get('/blog/not-yet-published')->assertNotFound();
    get('/en/blog/not-yet-published')->assertNotFound();
});

it('does not serve an article whose publish date is still in the future', function (): void {
    publishedArticle(['slug' => 'scheduled', 'published_at' => now()->addWeek()]);

    // `published` is a date test, not just a status test: an article queued
    // for next week is a draft until next week.
    get('/blog/scheduled')->assertNotFound();
});

it('emits BlogPosting and FAQPage schema and exactly one h1', function (): void {
    $post = publishedArticle(['slug' => 'with-questions']);

    $post->faqs()->attach(Faq::factory()->create([
        'question' => ['ar' => 'هل السعر يشمل الخامات؟', 'en' => 'Does the price include materials?'],
        'answer' => ['ar' => 'يعتمد على العقد.', 'en' => 'It depends on the contract.'],
    ])->id, ['sort' => 0]);

    $page = get('/blog/with-questions')->assertOk()->content();

    // The JSON-LD is encoded compactly, so there is no space after the colon.
    expect($page)
        ->toContain('"@type":"BlogPosting"')
        ->toContain('"@type":"FAQPage"')
        ->toContain('هل السعر يشمل الخامات؟');

    expect(substr_count($page, '<h1'))->toBe(1);
});

it('emits no FAQPage schema when the article has no questions', function (): void {
    publishedArticle(['slug' => 'no-questions']);

    $page = get('/blog/no-questions')->assertOk()->content();

    // An empty FAQPage is a structured-data error, not a neutral one.
    expect($page)->toContain('"@type":"BlogPosting"')
        ->and($page)->not->toContain('"@type":"FAQPage"');
});

it('links every table-of-contents entry to an anchor the body renders', function (): void {
    $post = publishedArticle(['slug' => 'anchored']);

    foreach (['ar' => '/blog/anchored', 'en' => '/en/blog/anchored'] as $locale => $url) {
        $page = get($url)->assertOk()->content();

        $headings = ArticleBody::headings($post->body ?? [], $locale);

        // The repeated heading has to be there, or the duplicate-anchor
        // counter is never actually under test.
        expect($headings)->toHaveCount(3)
            ->and(array_column($headings, 'id'))->toBe(array_unique(array_column($headings, 'id')));

        foreach ($headings as $heading) {
            $level = $heading['level'];

            // The body renders the anchor on the heading itself. Matched
            // loosely because the template's inline @if leaves slack
            // whitespace inside the tag, which is valid and not the point.
            expect($page)->toMatch(
                '/<h'.$level.'\s+id="'.preg_quote($heading['id'], '/').'"\s*>/u'
            );

            // ...and the table of contents points at it.
            expect($page)->toContain('href="#'.$heading['id'].'"');
        }
    }
});

it('derives reading time on save rather than taking it from the form', function (): void {
    $category = PostCategory::factory()->create(['slug' => 'derived']);

    $post = Post::factory()->published()->create([
        'post_category_id' => $category->id,
        'slug' => 'short-article',
        'body' => articleBody(),
        // An editor's guess, which must not survive the save.
        'reading_minutes' => 99,
    ]);

    expect($post->reading_minutes)
        ->toBe(ArticleBody::readingMinutes(articleBody()))
        ->and($post->reading_minutes)->toBe(1);

    // And it is recomputed when the body grows, with nobody retyping it.
    $long = array_merge(articleBody(), array_fill(0, 40, [
        'type' => 'p',
        'data' => ['text' => ['ar' => str_repeat('كلمة ', 30), 'en' => str_repeat('word ', 30)]],
    ]));

    $post->update(['body' => $long]);

    expect($post->refresh()->reading_minutes)->toBeGreaterThan(1);
});

it('reports no reading time for an article with no prose', function (): void {
    $post = publishedArticle(['slug' => 'empty-body', 'body' => []]);

    expect($post->reading_minutes)->toBe(0);
});

it('opens links inside the article in the language being read', function (): void {
    $link = static fn (string $type, string $url): array => [
        'type' => $type, 'data' => ['url' => $url, 'text' => ['ar' => 'رابط', 'en' => 'Link']],
    ];

    publishedArticle(['slug' => 'links', 'body' => [
        $link('svc', url('/services/kitchens')),
        $link('link', url('/en/blog/other').'?a=1#part'),
        $link('link', 'https://example.com/services/kitchens'),
        $link('link', url('/no-such/page/here')),
    ]]);

    get('/en/blog/links')->assertOk()
        ->assertSee('class="isvc" href="'.url('/en/services/kitchens').'"', false)
        ->assertSee('class="ilink" href="'.url('/en/blog/other').'?a=1#part"', false)
        ->assertSee('href="https://example.com/services/kitchens"', false)
        ->assertSee('href="'.url('/no-such/page/here').'"', false);

    get('/blog/links')->assertOk()
        ->assertSee('class="isvc" href="'.url('/services/kitchens').'"', false)
        ->assertSee('class="ilink" href="'.url('/blog/other').'?a=1#part"', false);
});

it('points the arrow on a card forward', function (): void {
    publishedArticle(['slug' => 'arrows', 'body' => [
        ['type' => 'link', 'data' => ['url' => url('/blog'), 'text' => ['ar' => 'رابط', 'en' => 'Link']]],
        ['type' => 'svc', 'data' => ['url' => url('/services'), 'text' => ['ar' => 'خدمة', 'en' => 'Service']]],
    ]]);

    // The left-to-right glyph: CSS mirrors it for Arabic.
    foreach (['/blog/arrows', '/en/blog/arrows'] as $path) {
        get($path)->assertOk()
            ->assertSee((string) Icons::path('arrowR'), false)
            ->assertDontSee((string) Icons::path('arrowL'), false);
    }
});
