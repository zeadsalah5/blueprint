<?php

declare(strict_types=1);

namespace Finishing\Content\Providers;

use Finishing\Content\Models\Author;
use Finishing\Content\Models\Page;
use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Content\Policies\ContentPolicy;
use Finishing\Content\Seo\AuthorSource;
use Finishing\Content\Seo\CategorySource;
use Finishing\Content\Seo\PageSource;
use Finishing\Content\Seo\PostLinkSource;
use Finishing\Content\Seo\PostSource;
use Finishing\Seo\Support\LinkSources;
use Finishing\Seo\Support\SeoSources;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ContentServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Author::class, ContentPolicy::class);
        Gate::policy(PostCategory::class, ContentPolicy::class);
        Gate::policy(Post::class, ContentPolicy::class);
        Gate::policy(Page::class, ContentPolicy::class);

        $sources = $this->app->make(SeoSources::class);
        $sources->register(new PostSource);
        $sources->register(new CategorySource);
        $sources->register(new AuthorSource);
        $sources->register(new PageSource);

        $this->app->make(LinkSources::class)->register(new PostLinkSource);
    }
}
