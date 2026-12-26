<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Providers;

use Finishing\Aftercare\Console\SendMaintenanceRemindersCommand;
use Finishing\Aftercare\Console\SendReviewRequestsCommand;
use Finishing\Aftercare\Events\AftercareChanged;
use Finishing\Aftercare\Field\RecordVisit;
use Finishing\Aftercare\Field\RecordVisitPhoto;
use Finishing\Aftercare\Filament\WarrantyTab;
use Finishing\Aftercare\Listeners\LogAftercareSettings;
use Finishing\Aftercare\Listeners\MailAftercareNews;
use Finishing\Aftercare\Listeners\PrepareWarrantyOnHandover;
use Finishing\Aftercare\Listeners\PushAftercareUpdate;
use Finishing\Aftercare\Livewire\PortalAftercare;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Models\WarrantyTemplate;
use Finishing\Aftercare\Policies\MaintenanceRequestPolicy;
use Finishing\Aftercare\Policies\WarrantyPolicy;
use Finishing\Aftercare\Policies\WarrantyTemplatePolicy;
use Finishing\Projects\Enums\SubmissionKind;
use Finishing\Projects\Events\ProjectHandedOver;
use Finishing\Projects\Field\FieldHandlers;
use Finishing\Projects\Filament\ProjectTabs;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\LaravelSettings\Events\SavingSettings;

class AftercareServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(FieldHandlers::class, static function (FieldHandlers $handlers): void {
            $handlers->register(SubmissionKind::Visit, RecordVisit::class);
            $handlers->register(SubmissionKind::VisitPhoto, RecordVisitPhoto::class);
        });

        $this->app->afterResolving(ProjectTabs::class, static fn (ProjectTabs $tabs) => $tabs->add(WarrantyTab::class));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SendMaintenanceRemindersCommand::class, SendReviewRequestsCommand::class]);
        }

        Gate::policy(Warranty::class, WarrantyPolicy::class);
        Gate::policy(WarrantyTemplate::class, WarrantyTemplatePolicy::class);
        Gate::policy(MaintenanceRequest::class, MaintenanceRequestPolicy::class);

        Livewire::component('portal-aftercare', PortalAftercare::class);

        Event::listen(ProjectHandedOver::class, PrepareWarrantyOnHandover::class);
        Event::listen(AftercareChanged::class, PushAftercareUpdate::class);
        Event::listen(AftercareChanged::class, MailAftercareNews::class);
        Event::listen(SavingSettings::class, LogAftercareSettings::class);
    }
}
