<?php

declare(strict_types=1);

namespace Finishing\Seo\Actions;

use Carbon\Carbon;
use Finishing\Core\Actions\Action;
use Finishing\Core\Support\Locales;
use Finishing\Seo\Support\SeoSources;
use Finishing\Seo\Support\StaticPages;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * The XML sitemaps, built from the database rather than by crawling.
 *
 * Split one file per type, as docs/blueprint.md section 5 requires: a single
 * file tells you a sitemap has errors, six tell you which kind of page has
 * them. The index at /sitemap.xml lists only the files that have something
 * in them.
 *
 * Every URL is emitted once per locale with the alternates both ways round,
 * which is how Google pairs an Arabic page with its English twin — and the
 * pair is published only when the record really has both translations, the
 * same rule the pages' own hreflang follows.
 *
 * `spatie/laravel-sitemap` is used purely as a builder. Its crawler, which
 * would fetch every page over HTTP, is never invoked: on shared hosting with
 * no long-running process that would be both slow and pointless when the
 * database already knows every URL.
 */
final class BuildSitemap implements Action
{
    public function __construct(
        private readonly SeoSources $sources,
        private readonly StaticPages $pages,
    ) {}

    /**
     * One type's sitemap, or null when that type has no indexable records —
     * an empty sitemap is an error in Search Console rather than a neutral
     * file.
     */
    public function handle(string $type): ?string
    {
        $source = $this->sources->get($type);

        if ($source === null) {
            return null;
        }

        $sitemap = Sitemap::create();
        $count = 0;

        foreach ($source->records() as $record) {
            if (! $record->isSeoIndexable()) {
                continue;
            }

            $translations = $record->seoTranslations();
            $present = [];

            foreach (Locales::SUPPORTED as $locale) {
                $value = $translations[$locale] ?? null;

                if (is_string($value) && trim($value) !== '') {
                    $present[] = $locale;
                }
            }

            // A record with no usable name in any locale has nothing to rank
            // for; it is a draft in all but status.
            if ($present === []) {
                continue;
            }

            foreach ($present as $locale) {
                $url = Url::create(lroute($record->seoRouteName(), $record->seoRouteParameters(), $locale));

                $lastModified = $record->seoLastModified();
                if ($lastModified !== null) {
                    $url->setLastModificationDate(Carbon::instance(
                        \DateTime::createFromInterface($lastModified)
                    ));
                }

                // Alternates only when the pair really exists, including the
                // page's own locale, which is what the protocol expects.
                if (count($present) > 1) {
                    foreach ($present as $alternate) {
                        $url->addAlternate(
                            lroute($record->seoRouteName(), $record->seoRouteParameters(), $alternate),
                            Locales::tag($alternate),
                        );
                    }
                }

                $sitemap->add($url);
                $count++;
            }
        }

        return $count === 0 ? null : $sitemap->render();
    }

    /**
     * The index: the static pages, then one entry per non-empty type.
     */
    public function index(): string
    {
        $parts = ['<?xml version="1.0" encoding="UTF-8"?>', '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];

        foreach (array_merge(['pages'], $this->sources->types()) as $type) {
            if ($type !== 'pages' && $this->handle($type) === null) {
                continue;
            }

            $parts[] = '  <sitemap><loc>'.e(route('seo.sitemap.type', ['type' => $type])).'</loc></sitemap>';
        }

        $parts[] = '</sitemapindex>';

        return implode("\n", $parts)."\n";
    }

    /**
     * The handful of pages that are not records: the homepage, the two
     * indexes, and whatever a module registered. They exist in both languages by definition.
     */
    public function staticPages(): string
    {
        $sitemap = Sitemap::create();

        foreach (['home', 'services.index', 'areas.index', ...$this->pages->names()] as $name) {
            foreach (Locales::SUPPORTED as $locale) {
                $url = Url::create(lroute($name, [], $locale));

                foreach (Locales::SUPPORTED as $alternate) {
                    $url->addAlternate(lroute($name, [], $alternate), Locales::tag($alternate));
                }

                $sitemap->add($url);
            }
        }

        return $sitemap->render();
    }
}
