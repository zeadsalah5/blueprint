<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Providers;

use Finishing\Core\Contracts\LocalProjectCount;
use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Portfolio\Policies\ShowcaseProjectPolicy;
use Finishing\Portfolio\Seo\ProjectLinkSource;
use Finishing\Portfolio\Seo\ProjectSource;
use Finishing\Portfolio\Support\DocumentedProjects;
use Finishing\Seo\Support\LinkSources;
use Finishing\Seo\Support\SeoSources;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class PortfolioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Replaces core's null counter, which has answered 0 since phase 04.
        // This single line is what makes a service x area landing page
        // publishable: the rule never changed, there was simply nowhere to
        // document the local work it asks for.
        $this->app->bind(LocalProjectCount::class, DocumentedProjects::class);
    }

    public function boot(): void
    {
        Gate::policy(ShowcaseProject::class, ShowcaseProjectPolicy::class);

        $this->app->make(SeoSources::class)->register(new ProjectSource);

        $this->app->make(LinkSources::class)->register(new ProjectLinkSource);
    }
}
