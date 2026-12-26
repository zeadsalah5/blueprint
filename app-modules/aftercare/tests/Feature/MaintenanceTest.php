<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Finishing\Aftercare\Actions\AnswerMaintenancePrice;
use Finishing\Aftercare\Actions\CancelMaintenanceRequest;
use Finishing\Aftercare\Actions\CancelWarranty;
use Finishing\Aftercare\Actions\ChangeCoverage;
use Finishing\Aftercare\Actions\CompleteVisit;
use Finishing\Aftercare\Actions\PriceMaintenance;
use Finishing\Aftercare\Data\VisitReport;
use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\CoverageBasis;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Enums\VisitStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Mail\MaintenanceForStaff;
use Finishing\Aftercare\Mail\VisitForSupervisor;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Aftercare\Tests\Support;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Mail\CustomerMail;
use Finishing\Notifications\Tests\Support as Messages;
use Finishing\Projects\Tests\Support as Projects;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(fn () => Projects::fakes());

it('marks a request on an ended item as paid, and the last day as covered', function (): void {
    travelTo('2026-01-15 12:00:00');
    [$project, $warranty] = Support::guaranteed();
    $paint = Support::item($warranty, 1);

    travelTo('2026-07-15 20:30:00');
    $last = Support::request($project, $paint);
    travelTo('2026-07-15 21:30:00');
    $late = Support::request($project, $paint);

    expect($last->coverage)->toBe(Coverage::Covered)->and($last->status)->toBe(MaintenanceStatus::Ready)
        ->and($late->coverage)->toBe(Coverage::Paid)->and($late->coverage_basis)->toBe(CoverageBasis::Expired)
        ->and($late->status)->toBe(MaintenanceStatus::NeedsPrice)
        ->and(Support::request($project, Support::item($warranty))->coverage)->toBe(Coverage::Covered);
});

it('treats what is not on a certificate as paid', function (): void {
    [$project, $warranty] = Support::guaranteed();
    expect(Support::request($project)->coverage_basis)->toBe(CoverageBasis::NotListed);

    app(CancelWarranty::class)->handle($warranty, 'سبب', null);
    expect(Support::request($project)->coverage_basis)->toBe(CoverageBasis::NoWarranty)
        ->and(fn () => Support::request($project, Support::item($warranty)))->toThrow(AftercareRefused::class);
});

it('opens one request for one form, and none before the handover or for a stranger', function (): void {
    $project = Support::handedOver();
    $key = (string) Str::uuid();
    $first = Support::request($project, key: $key);

    expect(Support::request($project, key: $key)->id)->toBe($first->id)
        ->and($first->reference)->toMatch('/^MR-\d{2}-\d{5}$/')
        ->and(fn () => Support::request(Projects::started()))->toThrow(AftercareRefused::class);

    $project->setRelation('customer', Support::handedOver()->customer);
    expect(fn () => Support::request($project))->toThrow(AftercareRefused::class)->and(MaintenanceRequest::count())->toBe(1);
});

it('keeps the photos or keeps nothing', function (): void {
    $project = Support::handedOver();
    $request = Support::request($project, pictures: [Projects::picture(), Projects::picture()]);
    expect($request->photos)->toHaveCount(2)->and(Storage::disk('local')->allFiles('maintenance'))->toHaveCount(4);

    Storage::disk('local')->put('sent/bad.jpg', 'not a picture');
    expect(fn () => Support::request($project, pictures: [Projects::picture(), Storage::disk('local')->path('sent/bad.jpg')]))->toThrow(AftercareRefused::class);
    expect(Storage::disk('local')->allFiles('maintenance'))->toHaveCount(4)->and(MaintenanceRequest::count())->toBe(1);
});

it('sends nobody for a paid repair before the customer agrees to its price', function (): void {
    $project = Support::handedOver();
    $request = Support::request($project);
    $schedule = fn () => Support::schedule($request, $project);

    expect($schedule)->toThrow(AftercareRefused::class);
    app(PriceMaintenance::class)->handle($request, 50_000, null);
    expect($schedule)->toThrow(AftercareRefused::class);

    // The office changed it while the customer was looking at the old one.
    app(PriceMaintenance::class)->handle($request, 70_000, null);
    $answer = Projects::answer($project);
    expect(fn () => app(AnswerMaintenancePrice::class)->handle($request, $answer, 50_000, true))->toThrow(AftercareRefused::class);

    app(AnswerMaintenancePrice::class)->handle($request, $answer, 70_000, false, 'غالي');
    expect($request->status)->toBe(MaintenanceStatus::Declined)->and($request->decline_reason)->toBe('غالي')->and($schedule)->toThrow(AftercareRefused::class);

    app(PriceMaintenance::class)->handle($request, 60_000, null);
    app(AnswerMaintenancePrice::class)->handle($request, $answer, 60_000, true);
    app(AnswerMaintenancePrice::class)->handle($request, $answer, 60_000, true);
    expect($request->answer_ip)->toBe('192.0.2.9')->and(fn () => app(PriceMaintenance::class)->handle($request, 90_000, null))->toThrow(AftercareRefused::class);
    $schedule();

    expect($request->status)->toBe(MaintenanceStatus::Scheduled)->and(MaintenanceVisit::count())->toBe(1)
        ->and(Activity::query()->where('event', 'maintenance.price_approved')->count())->toBe(1);
});

it('lets another customer decide nothing', function (): void {
    $request = Support::priced(Support::handedOver());
    $stranger = Projects::answer(Support::handedOver());

    expect(fn () => app(AnswerMaintenancePrice::class)->handle($request, $stranger, Support::PRICE, true))->toThrow(AftercareRefused::class)
        ->and(fn () => app(CancelMaintenanceRequest::class)->handle($request, $stranger->customer))->toThrow(AftercareRefused::class);
});

it('lets the office overrule the certificate, but never into a price nobody agreed to', function (): void {
    [$project, $warranty] = Support::guaranteed();
    $request = Support::request($project, Support::item($warranty));
    app(ChangeCoverage::class)->handle($request, Coverage::Paid, 'كسر من العميل');
    expect($request->status)->toBe(MaintenanceStatus::NeedsPrice)->and($request->coverage_basis)->toBe(CoverageBasis::Office)
        ->and(fn () => Support::schedule($request, $project))->toThrow(AftercareRefused::class);

    app(PriceMaintenance::class)->handle($request, 10_000, null);
    app(ChangeCoverage::class)->handle($request, Coverage::Covered, 'هنعملها على حسابنا');
    expect($request->price)->toBeNull()->and($request->status)->toBe(MaintenanceStatus::Ready);

    Support::schedule($request, $project);
    expect(fn () => app(ChangeCoverage::class)->handle($request, Coverage::Paid, 'سبب'))->toThrow(AftercareRefused::class);
});

it('visits, comes back if it must, and closes', function (): void {
    $project = Support::handedOver();
    $visit = Support::visit($project);
    $request = $visit->request;
    $supervisor = Projects::supervisor($project);
    $close = fn (MaintenanceVisit $visit, bool $solved) => app(CompleteVisit::class)->handle($visit, $supervisor,
        new VisitReport('غيرنا الجلدة', $solved, CarbonImmutable::now(), pictures: [Projects::picture()]));

    Support::schedule($request, $project, '+2 days');
    expect($request->visits()->count())->toBe(1);

    $close($visit->refresh(), false);
    expect($request->refresh()->status)->toBe(MaintenanceStatus::Ready)->and(fn () => $close($visit, true))->toThrow(AftercareRefused::class);

    Support::schedule($request, $project);
    $close(MaintenanceVisit::query()->where('standing_for', $request->id)->sole(), true);
    expect($request->refresh()->status)->toBe(MaintenanceStatus::Done)->and($request->visits)->toHaveCount(2)
        ->and($visit->refresh()->photos)->toHaveCount(1);
});

it('refuses a visit in the past or by somebody with no site app', function (): void {
    [$project, $warranty] = Support::guaranteed();
    $request = Support::request($project, Support::item($warranty));

    expect(fn () => Support::schedule($request, $project, '-1 hour'))->toThrow(AftercareRefused::class)
        ->and(fn () => Support::schedule($request, $project, supervisor: Projects::staff(StaffRole::Finance)->id))->toThrow(AftercareRefused::class);
});

it('lets the customer cancel until a visit is set, and the office after', function (): void {
    $project = Support::handedOver();
    $early = Support::request($project);
    app(CancelMaintenanceRequest::class)->handle($early, $project->customer);
    expect($early->status)->toBe(MaintenanceStatus::Cancelled);

    $visit = Support::visit($project);
    expect(fn () => app(CancelMaintenanceRequest::class)->handle($visit->request, $project->customer))->toThrow(AftercareRefused::class);
    app(CancelMaintenanceRequest::class)->handle($visit->request, Projects::manager($project), 'العميل مسافر');
    expect($visit->refresh()->status)->toBe(VisitStatus::Cancelled);
    Mail::assertQueued(VisitForSupervisor::class, fn (VisitForSupervisor $mail): bool => $mail->kind === 'cancelled');
});

it('tells the people who have to act, and the customer once it is open', function (): void {
    $project = Support::handedOver();
    $manager = Projects::manager($project);
    Support::visit($project);

    Mail::assertQueued(MaintenanceForStaff::class, 2);
    Mail::assertQueued(MaintenanceForStaff::class, fn (MaintenanceForStaff $mail): bool => $mail->hasTo($manager->email));
    Mail::assertQueued(VisitForSupervisor::class, fn (VisitForSupervisor $mail): bool => $mail->hasTo(Projects::supervisor($project)->email));
    expect(Messages::aboutProjects())->toBeEmpty();

    Support::open();
    $visit = Support::visit($project);
    app(CompleteVisit::class)->handle($visit, $manager, new VisitReport('تم', true, CarbonImmutable::now()));
    expect(Messages::aboutProjects()->map(fn (CustomerMail $mail): MessageKind => $mail->log->kind)->all())
        ->toBe([MessageKind::MaintenancePriced, MessageKind::MaintenanceScheduled, MessageKind::MaintenanceDone]);

    // A price is not written in an email.
    foreach ([...Messages::aboutProjects(), ...Mail::queued(MaintenanceForStaff::class), ...Mail::queued(VisitForSupervisor::class)] as $mail) {
        expect($mail->render())->not->toContain('43217', '43,217');
    }
});

it('writes to the administrators when a project has no manager left', function (): void {
    $admin = Projects::staff(StaffRole::Admin);
    $project = Support::handedOver();
    Projects::manager($project)->update(['is_active' => false]);
    Support::request($project);

    Mail::assertQueued(MaintenanceForStaff::class, fn (MaintenanceForStaff $mail): bool => $mail->hasTo($admin->email));
});
