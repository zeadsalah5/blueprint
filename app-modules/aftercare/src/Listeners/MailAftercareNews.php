<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Listeners;

use Carbon\CarbonImmutable;
use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Events\AftercareChanged;
use Finishing\Aftercare\Filament\Resources\MaintenanceRequestResource;
use Finishing\Aftercare\Mail\MaintenanceForStaff;
use Finishing\Aftercare\Mail\VisitForSupervisor;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Aftercare\Support\AftercareAccess;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Contracts\StaffAlerts;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Projects\Contracts\ProjectDirectory;
use Finishing\Projects\Data\ProjectFacts;
use Illuminate\Support\Facades\Mail;

/** Who hears about what. A customer is written to only while they can open what the email is about. */
final class MailAftercareNews
{
    public function __construct(
        private readonly ProjectDirectory $projects,
        private readonly CustomerMessages $messages,
        private readonly StaffAlerts $alerts,
    ) {}

    public function handle(AftercareChanged $event): void
    {
        $project = $this->projects->find($event->projectId);

        if ($project === null) {
            return;
        }

        $byOffice = ($event->details['by'] ?? null) !== 'customer';
        $kind = match ($event->news) {
            AftercareNews::WarrantyIssued => MessageKind::WarrantyIssued,
            AftercareNews::RequestPriced => MessageKind::MaintenancePriced,
            AftercareNews::VisitScheduled => MessageKind::MaintenanceScheduled,
            AftercareNews::VisitMoved => MessageKind::MaintenanceMoved,
            AftercareNews::RequestDone => MessageKind::MaintenanceDone,
            AftercareNews::RequestCancelled => $byOffice ? MessageKind::MaintenanceCancelled : null,
            default => null,
        };

        if ($kind !== null) {
            $this->tellCustomer($project, $kind, $event);
        }

        match ($event->news) {
            AftercareNews::VisitScheduled, AftercareNews::VisitMoved => self::tellSupervisor(
                MaintenanceVisit::query()->where('standing_for', $event->subjectId)->first(), $event->news === AftercareNews::VisitMoved ? 'moved' : 'scheduled'),
            AftercareNews::RequestCancelled => self::tellSupervisor(MaintenanceVisit::query()->whereKey((int) ($event->details['visit'] ?? 0))->first(), 'cancelled'),
            default => null,
        };

        $forStaff = in_array($event->news, [AftercareNews::RequestOpened, AftercareNews::PriceApproved, AftercareNews::PriceDeclined, AftercareNews::VisitUnsolved], true)
            || ($event->news === AftercareNews::RequestCancelled && ! $byOffice);

        if ($forStaff) {
            $this->tellStaff($project, MaintenanceRequest::query()->findOrFail($event->subjectId), $event->news);
        }
    }

    private function tellCustomer(ProjectFacts $project, MessageKind $kind, AftercareChanged $event): void
    {
        if (! AftercareAccess::isOpen()) {
            return;
        }

        $words = ['reference' => (string) ($event->details['reference'] ?? '')];

        if ($kind === MessageKind::MaintenanceScheduled || $kind === MessageKind::MaintenanceMoved) {
            $visit = MaintenanceVisit::query()->where('standing_for', $event->subjectId)->firstOrFail();
            $words['when'] = CarbonImmutable::parse($visit->starts_at)->timezone('Africa/Cairo')->settings(['locale' => 'ar'])->isoFormat('dddd D MMMM، h:mm a');
        }

        $this->messages->send(new OutgoingMessage($kind, $project->customerEmail, $words, $project->customerId, route('filament.portal.project', $project->ulid).'#aftercare'));
    }

    /** @param 'scheduled'|'moved'|'cancelled' $kind */
    private static function tellSupervisor(?MaintenanceVisit $visit, string $kind): void
    {
        if ($visit !== null && $visit->supervisor->is_active) {
            Mail::to($visit->supervisor->email)->locale('ar')->queue((new VisitForSupervisor($visit, $kind))->afterCommit());
        }
    }

    /** The project's manager, or the administrators where it has none any more. */
    private function tellStaff(ProjectFacts $project, MaintenanceRequest $request, AftercareNews $news): void
    {
        $people = User::query()->where('is_active', true)->whereKey($project->managerId ?? 0)->get();

        if ($people->isEmpty()) {
            $people = User::query()->where('is_active', true)
                ->whereHas('roles', static fn ($roles) => $roles->whereIn('name', [StaffRole::SuperAdmin->value, StaffRole::Admin->value]))->get();
        }

        foreach ($people as $person) {
            Mail::to($person->email)->locale('ar')->queue((new MaintenanceForStaff($request, $news))->afterCommit());
        }

        $this->alerts->tell($people, $news->label(), $request->reference.' — '.$request->category,
            MaintenanceRequestResource::getUrl('view', ['record' => $request], panel: 'admin'));
    }
}
