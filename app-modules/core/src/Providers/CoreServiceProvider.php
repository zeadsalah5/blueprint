<?php

declare(strict_types=1);

namespace Finishing\Core\Providers;

use Finishing\Core\Contracts\LocalProjectCount;
use Finishing\Core\Support\NoLocalProjects;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The projects live in `portfolio`, which arrives in phase 05. Until
        // it binds a real counter this one answers 0, which is what keeps
        // every service x area landing page a draft (see HasLocalProject).
        $this->app->bind(LocalProjectCount::class, NoLocalProjects::class);
    }

    public function boot(): void {}
}
