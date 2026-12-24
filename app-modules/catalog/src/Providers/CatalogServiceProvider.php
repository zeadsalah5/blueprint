<?php

declare(strict_types=1);

namespace Finishing\Catalog\Providers;

use Finishing\Catalog\Actions\AssessLandingPage;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Brand;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Material;
use Finishing\Catalog\Models\MaterialCategory;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Catalog\Observers\LandingSlugRedirects;
use Finishing\Catalog\Policies\CatalogPolicy;
use Finishing\Catalog\Policies\MaterialPolicy;
use Finishing\Catalog\Seo\AreaSource;
use Finishing\Catalog\Seo\CatalogLinkSource;
use Finishing\Catalog\Seo\LandingSource;
use Finishing\Catalog\Seo\ServiceSource;
use Finishing\Seo\Observers\SlugRedirects;
use Finishing\Seo\Support\LinkSources;
use Finishing\Seo\Support\SeoSources;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Area::class, CatalogPolicy::class);
        Gate::policy(FinishingLevel::class, CatalogPolicy::class);
        Gate::policy(LandingPage::class, CatalogPolicy::class);
        Gate::policy(ServiceCategory::class, CatalogPolicy::class);
        Gate::policy(Service::class, CatalogPolicy::class);
        Gate::policy(Brand::class, MaterialPolicy::class);
        Gate::policy(MaterialCategory::class, MaterialPolicy::class);
        Gate::policy(Material::class, MaterialPolicy::class);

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

        $this->app->make(LinkSources::class)->register(new CatalogLinkSource);
    }
}
