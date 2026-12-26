<?php

declare(strict_types=1);

namespace Finishing\Seo\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The crawler-facing decisions the owner should be able to change without a
 * deploy.
 *
 * Chiefly whether to let the AI crawlers in. The blueprint argues for yes —
 * being quotable in ChatGPT and Perplexity is most of the GEO opportunity in
 * this market — but it is the company's content and the company's call, and
 * a decision like that belongs in the admin rather than in a file only a
 * developer can reach.
 */
class SeoSettings extends Settings
{
    /** The domain search engines may index, or null for none. Change it through `AllowIndexing`. */
    public ?string $indexing_host;

    /** Extra lines appended to the generated robots.txt verbatim. */
    public ?string $robots_extra;

    /** Whether GPTBot, ClaudeBot, PerplexityBot and friends may crawl. */
    public bool $allow_ai_crawlers;

    /** Whether llms.txt is served at all. */
    public bool $publish_llms_txt;

    public static function group(): string
    {
        return 'seo';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [];
    }
}
