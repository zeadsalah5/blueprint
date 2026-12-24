<?php

declare(strict_types=1);

namespace Finishing\Projects\Providers;

use Finishing\Projects\Contracts\FieldProjects;
use Finishing\Projects\Field\FieldHandlers;
use Finishing\Projects\Field\NoFieldProjects;
use Finishing\Projects\Listeners\OpenProjectForContract;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Policies\ProjectPolicy;
use Finishing\Sales\Events\ContractSigned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ProjectsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FieldProjects::class, NoFieldProjects::class);
        $this->app->singleton(FieldHandlers::class);
    }

    public function boot(): void
    {
        Gate::policy(Project::class, ProjectPolicy::class);

        Event::listen(ContractSigned::class, OpenProjectForContract::class);
    }
}
