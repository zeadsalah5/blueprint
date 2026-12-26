<?php

declare(strict_types=1);

namespace Finishing\Seo\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Seo\Settings\SeoSettings;
use Finishing\Seo\Support\Robots;

/**
 * `robots.txt`, generated from the database.
 *
 * Generated rather than a static file so the owner's decision about AI
 * crawlers takes effect when they make it, and so the sitemap line always
 * points at a URL that exists.
 *
 * The disallowed paths are the ones CLAUDE.md says must never be indexed —
 * the admin panels, the internal search, filtered listings and the thank-you
 * page. They carry `noindex` as well; `robots.txt` only asks a crawler not to
 * fetch them, and a page it never fetches is a page whose `noindex` it never
 * reads, so the two are belt and braces rather than alternatives.
 */
final class BuildRobotsTxt implements Action
{
    /**
     * The crawlers that train on or answer from the open web.
     *
     * Listed by name rather than blanket-allowed so the owner's switch means
     * something: `User-agent: *` would let them in regardless.
     */
    private const array AI_CRAWLERS = [
        'GPTBot',
        'OAI-SearchBot',
        'ChatGPT-User',
        'ClaudeBot',
        'Claude-User',
        'PerplexityBot',
        'Google-Extended',
        'Applebot-Extended',
        'CCBot',
    ];

    public function __construct(
        private readonly SeoSettings $settings,
    ) {}

    public function handle(): string
    {
        // Closed: every response says noindex, and search engines are let in to
        // read it. A page they may not fetch can still be listed from a link
        // elsewhere. The AI crawlers are kept out, since noindex means nothing
        // to most of them.
        if (! Robots::allowsIndexing()) {
            $lines = ['# Not for indexing: every page here says noindex.', 'User-agent: *', 'Disallow:', ''];

            foreach (self::AI_CRAWLERS as $crawler) {
                $lines[] = 'User-agent: '.$crawler;
            }

            return implode("\n", [...$lines, 'Disallow: /'])."\n";
        }

        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /portal',
            'Disallow: /field',
            'Disallow: /search',
            'Disallow: /thank-you',
            'Disallow: /*?*filter=',
            'Disallow: /*?*page=',
            '',
        ];

        foreach (self::AI_CRAWLERS as $crawler) {
            $lines[] = 'User-agent: '.$crawler;
            $lines[] = $this->settings->allow_ai_crawlers ? 'Allow: /' : 'Disallow: /';
            $lines[] = '';
        }

        $extra = trim((string) $this->settings->robots_extra);

        if ($extra !== '') {
            $lines[] = $extra;
            $lines[] = '';
        }

        $lines[] = 'Sitemap: '.route('seo.sitemap');

        if ($this->settings->publish_llms_txt) {
            $lines[] = '# '.route('seo.llms');
        }

        return implode("\n", $lines)."\n";
    }
}
