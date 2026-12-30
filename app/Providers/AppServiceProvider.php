<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\CheckHealth;
use App\Support\SiteChrome;
use Filament\Support\Facades\FilamentTimezone;
use Finishing\Seo\Support\StaticPages;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Event;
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
        Event::listen(DiagnosingHealth::class, CheckHealth::class);

        // Every time in the panels is read and typed in Cairo. The database
        // stays on UTC, and a plain date (a due day) is not moved.
        FilamentTimezone::set('Africa/Cairo');

        $this->callAfterResolving(StaticPages::class, static function (StaticPages $pages): void {
            $pages->register('quote', static fn (): bool => true);
            $pages->register('contact', static fn (): bool => true);
            $pages->register('projects.index', static fn (): bool => app(SiteChrome::class)->hasProjects());
            $pages->register('blog.index', static fn (): bool => app(SiteChrome::class)->hasPosts());
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
