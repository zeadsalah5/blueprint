<?php

declare(strict_types=1);

namespace Finishing\Seo\Http\Controllers;

use Finishing\Seo\Actions\BuildLlmsTxt;
use Finishing\Seo\Actions\BuildRobotsTxt;
use Finishing\Seo\Actions\BuildSitemap;
use Finishing\Seo\Settings\SeoSettings;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * robots.txt, llms.txt and the sitemaps.
 *
 * Each is cached for an hour and the whole set is dropped when anything is
 * published (`ClearSeoCaches`), so a crawler arriving a second after an
 * editor presses publish sees the new page — and one arriving during a
 * crawl storm does not rebuild the catalogue each time.
 *
 * The cache driver is `database` on this host (ADR 19), so these are a
 * single indexed row read rather than a file write.
 */
class SeoFilesController
{
    /** An hour. Long enough to absorb a crawl, short enough that a missed cache clear self-heals. */
    public const int TTL = 3600;

    public const string CACHE_TAG = 'seo:files';

    public function robots(BuildRobotsTxt $action): Response
    {
        $body = Cache::remember(self::CACHE_TAG.':robots', self::TTL, fn (): string => $action->handle());

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(BuildLlmsTxt $action, SeoSettings $settings): Response
    {
        if (! $settings->publish_llms_txt) {
            throw new NotFoundHttpException;
        }

        $body = Cache::remember(self::CACHE_TAG.':llms', self::TTL, fn (): string => $action->handle());

        return response($body, 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }

    public function sitemapIndex(BuildSitemap $action): Response
    {
        $body = Cache::remember(self::CACHE_TAG.':index', self::TTL, fn (): string => $action->index());

        return response($body, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function sitemap(string $type, BuildSitemap $action): Response
    {
        $body = Cache::remember(
            self::CACHE_TAG.':'.$type,
            self::TTL,
            fn (): ?string => $type === 'pages' ? $action->staticPages() : $action->handle($type),
        );

        if ($body === null) {
            // A type with nothing published has no sitemap, and the index
            // does not list one. Answering 404 rather than an empty file
            // keeps Search Console quiet.
            throw new NotFoundHttpException;
        }

        return response($body, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
