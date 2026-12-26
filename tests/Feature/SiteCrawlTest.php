<?php

declare(strict_types=1);

use Finishing\Catalog\Database\Seeders\CatalogSeeder;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Content\Models\Author;
use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Seo\Actions\AllowIndexing;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\get;
use function Pest\Laravel\seed;

/**
 * Walks the whole site the way a search engine does: from the home page and the
 * sitemaps, following every link.
 */
it('has no dead link, and every page says what a search engine needs', function (): void {
    Cache::flush();
    app(AllowIndexing::class)->handle(true);
    seed(CatalogSeeder::class);
    Service::query()->update(['status' => PublishStatus::Published, 'published_at' => now()]);
    ServiceCategory::query()->update(['status' => PublishStatus::Published]);
    // A few are enough: every area page is the same template.
    Area::query()->whereNull('parent_id')->update(['is_active' => true]);
    Area::query()->whereNotNull('parent_id')->limit(4)->update(['is_active' => true]);
    FinishingLevel::query()->update(['is_active' => true]);
    // The seeder leaves these empty for an editor, and a page with nothing
    // written has no description on purpose (SeoMetaTest).
    Service::query()->each(static fn (Service $service) => $service->update(['summary' => ['ar' => "ملخص {$service->slug}", 'en' => "About {$service->slug}"]]));
    Area::query()->each(static fn (Area $area) => $area->update(['intro' => ['ar' => "نبذة {$area->slug}", 'en' => "In {$area->slug}"]]));
    $author = Author::factory()->create(['is_active' => true]);
    foreach ([1, 2] as $n) {
        $category = PostCategory::factory()->create(['name' => ['ar' => "قسم {$n}", 'en' => "Topic {$n}"]]);
        Post::factory()->published()->create([
            'title' => ['ar' => "مقال {$n}", 'en' => "Article {$n}"], 'author_id' => $author->id, 'post_category_id' => $category->id,
        ]);
        // One of the two carried out by a service that is not published.
        ShowcaseProject::factory()->published()->create([
            'title' => ['ar' => "مشروع {$n}", 'en' => "Project {$n}"],
            'service_id' => $n === 1 ? Service::query()->value('id') : Service::factory()->create()->id,
        ]);
    }

    $base = rtrim((string) config('app.url'), '/');
    $path = static fn (string $url): string => (string) (parse_url($url, PHP_URL_PATH) ?: '/');
    $queue = ['/' => 'start', '/en' => 'start'];
    $listed = [];

    preg_match_all('/<loc>([^<]+)</', get('/sitemap.xml')->assertOk()->content(), $maps);
    foreach ($maps[1] as $map) {
        preg_match_all('/<loc>([^<]+)</', get($path($map))->assertOk()->content(), $pages);
        foreach ($pages[1] as $url) {
            $listed[$path($url)] = true;
            $queue[$path($url)] ??= 'sitemap';
        }
    }

    $seen = [];
    $problems = [];
    $titles = [];

    while ($queue !== []) {
        $page = (string) array_key_first($queue);
        $from = $queue[$page];
        unset($queue[$page]);
        $seen[$page] = true;

        $response = get($page);

        if ($response->getStatusCode() !== 200) {
            $problems[] = "{$page} is {$response->getStatusCode()}, linked from {$from}";

            continue;
        }

        $html = $response->content();
        preg_match('/<meta name="robots" content="([^"]*)"/', $html, $robots);
        $isIndexed = ! str_contains($robots[1] ?? '', 'noindex');

        if (substr_count($html, '<h1') !== 1) {
            $problems[] = "{$page} has ".substr_count($html, '<h1').' h1';
        }

        if ($isIndexed) {
            preg_match('/<title>([^<]*)</', $html, $title);
            preg_match('/<meta name="description" content="([^"]*)"/', $html, $description);
            preg_match('/<link rel="canonical" href="([^"]*)"/', $html, $canonical);

            if ($path($canonical[1] ?? 'none') !== $page) {
                $problems[] = "{$page} points its canonical at ".($canonical[1] ?? 'nothing');
            }
            if (trim($description[1] ?? '') === '') {
                $problems[] = "{$page} has no description";
            }
            if (isset($titles[$title[1] ?? ''])) {
                $problems[] = "{$page} has the same title as ".$titles[$title[1] ?? ''];
            }
            $titles[$title[1] ?? ''] = $page;

            if (! isset($listed[$page])) {
                $problems[] = "{$page} is indexed but in no sitemap";
            }
        } elseif (isset($listed[$page])) {
            $problems[] = "{$page} is in a sitemap but says noindex";
        }

        foreach (preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $json) ? $json[1] : [] as $graph) {
            if (json_decode($graph) === null) {
                $problems[] = "{$page} has broken JSON-LD";
            }
        }

        preg_match_all('/<a\s[^>]*href="([^"#]+)/', $html, $links);
        foreach ($links[1] as $link) {
            $link = html_entity_decode($link);
            $isOurs = str_starts_with($link, '/') || str_starts_with($link, $base);

            if ($isOurs && ! str_contains($link, '?') && ! isset($seen[$path($link)])) {
                $queue[$path($link)] ??= $page;
            }
        }
    }

    expect(count($seen))->toBeGreaterThan(60)
        ->and($problems)->toBe([]);
});
