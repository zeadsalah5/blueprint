<?php

declare(strict_types=1);

namespace Finishing\Content\Providers;

use Finishing\Content\Seo\CategorySource;
use Finishing\Content\Seo\PostLinkSource;
use Finishing\Content\Seo\PostSource;
use Finishing\Seo\Support\LinkSources;
use Finishing\Seo\Support\SeoSources;
use Illuminate\Support\ServiceProvider;

class ContentServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $sources = $this->app->make(SeoSources::class);
        $sources->register(new PostSource);
        $sources->register(new CategorySource);

        $this->app->make(LinkSources::class)->register(new PostLinkSource);
    }
}
