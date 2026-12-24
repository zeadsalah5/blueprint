<?php

declare(strict_types=1);

namespace Finishing\Projects\Providers;

use Finishing\Projects\Contracts\FieldProjects;
use Finishing\Projects\Field\FieldHandlers;
use Finishing\Projects\Field\NoFieldProjects;
use Illuminate\Support\ServiceProvider;

class ProjectsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FieldProjects::class, NoFieldProjects::class);
        $this->app->singleton(FieldHandlers::class);
    }

    public function boot(): void {}
}
