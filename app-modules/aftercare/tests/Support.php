<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Tests;

use Carbon\CarbonImmutable;
use Finishing\Aftercare\Actions\AnswerMaintenancePrice;
use Finishing\Aftercare\Actions\IssueWarranty;
use Finishing\Aftercare\Actions\OpenMaintenanceRequest;
use Finishing\Aftercare\Actions\PrepareWarranty;
use Finishing\Aftercare\Actions\PriceMaintenance;
use Finishing\Aftercare\Actions\ScheduleVisit;
use Finishing\Aftercare\Data\MaintenanceInput;
use Finishing\Aftercare\Data\VisitPlan;
use Finishing\Aftercare\Enums\AftercareFeature;
use Finishing\Aftercare\Enums\Urgency;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Models\WarrantyTemplate;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Projects\Actions\ChangeProjectStatus;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Tests\Support as Projects;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use RuntimeException;

final class Support
{
    public static function open(): void
    {
        Feature::for(null)->activate([PanelFeature::ClientPortal->value, AftercareFeature::Aftercare->value]);
    }

    public static function template(): WarrantyTemplate
    {
        return WarrantyTemplate::query()->create(['name' => 'شقق', 'items' => [
            ['name' => 'السباكة', 'months' => 12], ['name' => 'الدهانات', 'months' => 6],
        ], 'terms' => 'لا يشمل سوء الاستخدام.']);
    }

    /** Handed over today. */
    public static function handedOver(): Project
    {
        $project = Projects::started();
        $project->customer->update(['email' => $project->reference.'@customer.test']);
        app(ChangeProjectStatus::class)->handle($project, ProjectStatus::Completed);

        return $project;
    }

    /** @return array{Project, Warranty} */
    public static function guaranteed(): array
    {
        self::template();
        $project = self::handedOver();
        $warranty = app(PrepareWarranty::class)->handle($project->id);
        app(IssueWarranty::class)->handle($warranty, null);

        return [$project, $warranty];
    }

    /** What the form sends for one line of a certificate. */
    public static function item(Warranty $warranty, int $line = 0): string
    {
        return $warranty->items[$line]->ulid ?? throw new RuntimeException;
    }

    /** @param list<string> $pictures */
    public static function request(Project $project, ?string $item = null, array $pictures = [], ?string $key = null): MaintenanceRequest
    {
        return app(OpenMaintenanceRequest::class)->handle(
            new MaintenanceInput($key ?? (string) Str::uuid(), $project->id, $item, 'تسريب تحت الحوض', Urgency::Urgent, $pictures), $project->customer);
    }

    /** 43,217 pounds: a number that turns up nowhere by chance. */
    public const int PRICE = 4_321_700;

    public static function priced(Project $project, int $price = self::PRICE): MaintenanceRequest
    {
        $request = self::request($project);
        app(PriceMaintenance::class)->handle($request, $price, null);

        return $request;
    }

    /** Paid for, agreed to, and with a date. */
    public static function visit(Project $project): MaintenanceVisit
    {
        $request = self::priced($project);
        app(AnswerMaintenancePrice::class)->handle($request, Projects::answer($project), self::PRICE, true);
        self::schedule($request, $project);

        return $request->visit ?? throw new RuntimeException;
    }

    public static function schedule(MaintenanceRequest $request, Project $project, string $when = '+1 day', ?int $supervisor = null): void
    {
        $start = CarbonImmutable::now()->modify($when);
        app(ScheduleVisit::class)->handle($request, new VisitPlan($supervisor ?? (int) $project->supervisor_id, $start, $start->addHours(2), 'عمارة 5، الدور التالت'));
    }
}
