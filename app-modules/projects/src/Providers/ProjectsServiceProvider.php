<?php

declare(strict_types=1);

namespace Finishing\Projects\Providers;

use Finishing\Core\Realtime\ChannelAccess;
use Finishing\Projects\Console\SendPaymentRemindersCommand;
use Finishing\Projects\Console\SendSiteReportDigestsCommand;
use Finishing\Projects\Contracts\FieldProjects;
use Finishing\Projects\Contracts\ProjectDirectory;
use Finishing\Projects\Enums\SubmissionKind;
use Finishing\Projects\Events\ChangeOrderAnswered;
use Finishing\Projects\Events\ChangeOrderProposed;
use Finishing\Projects\Events\MessagePosted;
use Finishing\Projects\Events\PaymentChanged;
use Finishing\Projects\Events\ProjectChanged;
use Finishing\Projects\Field\AssignedProjects;
use Finishing\Projects\Field\FieldHandlers;
use Finishing\Projects\Field\Handlers\RecordCheckIn;
use Finishing\Projects\Field\Handlers\RecordIssue;
use Finishing\Projects\Field\Handlers\RecordMaterial;
use Finishing\Projects\Field\Handlers\RecordPhoto;
use Finishing\Projects\Field\Handlers\RecordReport;
use Finishing\Projects\Filament\ProjectTabs;
use Finishing\Projects\Listeners\AddExtraPayment;
use Finishing\Projects\Listeners\LogPaymentSettings;
use Finishing\Projects\Listeners\MailChangeOrder;
use Finishing\Projects\Listeners\MailChangeOrderAnswer;
use Finishing\Projects\Listeners\MailPaymentNews;
use Finishing\Projects\Listeners\MailProjectMessage;
use Finishing\Projects\Listeners\OpenProjectForContract;
use Finishing\Projects\Listeners\PushProjectUpdate;
use Finishing\Projects\Livewire\PortalPayments;
use Finishing\Projects\Livewire\PortalProject;
use Finishing\Projects\Models\PhaseTemplate;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Policies\PhaseTemplatePolicy;
use Finishing\Projects\Policies\ProjectPolicy;
use Finishing\Projects\Support\ProjectAccess;
use Finishing\Projects\Support\ProjectRecords;
use Finishing\Sales\Events\ContractExtended;
use Finishing\Sales\Events\ContractSigned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\LaravelSettings\Events\SavingSettings;

class ProjectsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FieldProjects::class, AssignedProjects::class);
        $this->app->bind(ProjectDirectory::class, ProjectRecords::class);
        $this->app->singleton(ProjectTabs::class);

        $this->app->singleton(FieldHandlers::class, static function (): FieldHandlers {
            $handlers = new FieldHandlers;
            $handlers->register(SubmissionKind::CheckIn, RecordCheckIn::class);
            $handlers->register(SubmissionKind::Report, RecordReport::class);
            $handlers->register(SubmissionKind::Photo, RecordPhoto::class);
            $handlers->register(SubmissionKind::Issue, RecordIssue::class);
            $handlers->register(SubmissionKind::Material, RecordMaterial::class);

            return $handlers;
        });
    }

    public function boot(ChannelAccess $channels): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SendPaymentRemindersCommand::class, SendSiteReportDigestsCommand::class]);
        }

        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(PhaseTemplate::class, PhaseTemplatePolicy::class);

        $channels->allow('project', ProjectAccess::canListen(...));
        Livewire::component('portal-project', PortalProject::class);
        Livewire::component('portal-payments', PortalPayments::class);

        Event::listen(ContractSigned::class, OpenProjectForContract::class);
        Event::listen(ProjectChanged::class, PushProjectUpdate::class);
        Event::listen(ChangeOrderProposed::class, MailChangeOrder::class);
        Event::listen(ChangeOrderAnswered::class, MailChangeOrderAnswer::class);
        Event::listen(MessagePosted::class, MailProjectMessage::class);
        Event::listen(ContractExtended::class, AddExtraPayment::class);
        Event::listen(PaymentChanged::class, MailPaymentNews::class);
        Event::listen(SavingSettings::class, LogPaymentSettings::class);
    }
}
