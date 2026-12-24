<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\SiteChrome;
use Finishing\Seo\Support\StaticPages;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped, not a plain singleton: the chrome's queries are per request,
        // and a singleton would survive into the next one on any long-running
        // worker and serve a stale catalogue.
        $this->app->scoped(SiteChrome::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(StaticPages::class, static function (StaticPages $pages): void {
            $pages->register('quote', static fn (): bool => true);
            $pages->register('contact', static fn (): bool => true);
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
