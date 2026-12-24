<?php

declare(strict_types=1);

namespace Finishing\Seo\Providers;

use Finishing\Core\Events\ContentPublished;
use Finishing\Seo\Console\PruneNotFoundHits;
use Finishing\Seo\Listeners\ClearSeoCaches;
use Finishing\Seo\Listeners\RefreshInternalLinks;
use Finishing\Seo\Models\KeywordCluster;
use Finishing\Seo\Models\NotFoundHit;
use Finishing\Seo\Models\Redirect;
use Finishing\Seo\Policies\SeoPolicy;
use Finishing\Seo\Support\LinkSources;
use Finishing\Seo\Support\SeoSources;
use Finishing\Seo\Support\StaticPages;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * The module's own views and routes.
 *
 * `internachi/modular` creates `routes/seo-routes.php` by convention but
 * loads nothing itself, so the provider does it. The routes here are the
 * global, locale-less ones — `robots.txt`, `llms.txt` and the sitemaps. The
 * public pages stay in `routes/web.php` with the rest of the site, because
 * they belong to the locale groups `lroute()` resolves against.
 */
class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/seo.php', 'seo');

        // One registry for the whole request: each module adds its own URLs
        // to it from its provider, so this module builds a sitemap of the
        // site without naming another module's models.
        $this->app->singleton(SeoSources::class);
        $this->app->singleton(LinkSources::class);
        $this->app->singleton(StaticPages::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([PruneNotFoundHits::class]);
        }

        Gate::policy(KeywordCluster::class, SeoPolicy::class);
        Gate::policy(NotFoundHit::class, SeoPolicy::class);
        Gate::policy(Redirect::class, SeoPolicy::class);

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'seo');
        $this->loadRoutesFrom(__DIR__.'/../../routes/seo-routes.php');

        Event::listen(ContentPublished::class, ClearSeoCaches::class);
        Event::listen(ContentPublished::class, RefreshInternalLinks::class);
    }
}
