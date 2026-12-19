<?php

declare(strict_types=1);

namespace Finishing\Catalog\Seo;

use Finishing\Catalog\Models\LandingPage;
use Finishing\Seo\Contracts\SeoSource;

/**
 * Published service x area pages.
 *
 * "Only published combos are linked or in the sitemap" is the rule
 * (docs/design/README.md), and `scopePublished()` is the one gate — the same
 * one the controller 404s on, so the sitemap and the site can never disagree
 * about which of these exist.
 */
final class LandingSource implements SeoSource
{
    public function type(): string
    {
        return 'landings';
    }

    public function records(): iterable
    {
        foreach (LandingPage::query()->published()->with(['service', 'area'])->cursor() as $page) {
            yield $page;
        }
    }
}
