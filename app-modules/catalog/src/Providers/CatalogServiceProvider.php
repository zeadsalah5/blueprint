<?php

declare(strict_types=1);

namespace Finishing\Catalog\Providers;

use Finishing\Catalog\Actions\AssessLandingPage;
use Finishing\Catalog\Listeners\RefreshInternalLinks;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Observers\LandingSlugRedirects;
use Finishing\Catalog\Seo\AreaSource;
use Finishing\Catalog\Seo\LandingSource;
use Finishing\Catalog\Seo\ServiceSource;
use Finishing\Core\Events\ContentPublished;
use Finishing\Seo\Observers\SlugRedirects;
use Finishing\Seo\Support\SeoSources;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The list of publish checks is a decision, not a dependency graph:
        // built once here so the admin, the Action and the tests all run the
        // same rules in the same order.
        $this->app->bind(AssessLandingPage::class, static fn (): AssessLandingPage => AssessLandingPage::make());
    }

    public function boot(): void
    {
        // Changing a slug writes a 301 (CLAUDE.md). The generic observer
        // covers each record's own page; the second one covers the service x
        // area URLs that a rename takes with it, which only this module can
        // know about.
        foreach ([Service::class, Area::class] as $model) {
            $model::observe(SlugRedirects::class);
            $model::observe(LandingSlugRedirects::class);
        }

        // The catalog owns three of the site's URL types and says so; the
        // seo module never names a model of ours.
        $sources = $this->app->make(SeoSources::class);
        $sources->register(new ServiceSource);
        $sources->register(new AreaSource);
        $sources->register(new LandingSource);

        Event::listen(ContentPublished::class, RefreshInternalLinks::class);
    }
}
