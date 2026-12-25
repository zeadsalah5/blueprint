<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Projects\Actions\AssignProjectTeam;
use Finishing\Projects\Actions\ChangeProjectStatus;
use Finishing\Projects\Actions\MarkMessagesRead;
use Finishing\Projects\Actions\MoveMaterialRequest;
use Finishing\Projects\Actions\PlanPhase;
use Finishing\Projects\Actions\PostMessage;
use Finishing\Projects\Actions\ReportIssue;
use Finishing\Projects\Actions\RequestMaterial;
use Finishing\Projects\Actions\ResolveIssue;
use Finishing\Projects\Actions\StartProject;
use Finishing\Projects\Actions\UpdatePhase;
use Finishing\Projects\Data\PhasePlan;
use Finishing\Projects\Data\StartProjectData;
use Finishing\Projects\Enums\MaterialStatus;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Events\ProjectChanged;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\PhaseTemplate;
use Finishing\Projects\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(fn () => Support::fakes());

function projectProblem(callable $act): ?ProjectProblem
{
    try {
        $act();
    } catch (ProjectRefused $refused) {
        return $refused->problem;
    }

    return null;
}

it('starts with a team and the nine phases, once', function (): void {
    $project = Support::started();

    expect($project->status)->toBe(ProjectStatus::Active)
        ->and($project->phases()->count())->toBe(9)
        ->and($project->phases()->first()?->name)->toBe('هدم وتكسير')
        ->and($project->progress())->toBe(0);

    $again = new StartProjectData((int) $project->manager_id, (int) $project->supervisor_id, null, now(), now());
    expect(projectProblem(fn () => app(StartProject::class)->handle($project, $again)))->toBe(ProjectProblem::AlreadyStarted)
        ->and($project->phases()->count())->toBe(9);
});

it('prefers the template made for the kind of unit, and copies it', function (): void {
    $template = PhaseTemplate::query()->create(['name' => 'فيلات', 'property_type' => PropertyType::cases()[0], 'phases' => [['name' => 'واجهات', 'tasks' => ['سقالات', 'محارة']]]]);
    $manager = Support::staff(StaffRole::ProjectManager);
    $project = app(StartProject::class)->handle(Support::planned(), new StartProjectData($manager->id, $manager->id, PropertyType::cases()[0], now(), now()));

    $template->update(['phases' => [['name' => 'حاجة تانية']]]);
    $phase = $project->phases()->sole();
    expect($phase->name)->toBe('واجهات')->and($phase->tasks()->pluck('title')->all())->toBe(['سقالات', 'محارة']);
});

it('dates a phase by its progress', function (): void {
    $phase = Support::started()->phases()->firstOrFail();
    $update = app(UpdatePhase::class);

    $update->handle($phase, 40, CarbonImmutable::parse('2026-01-05 23:30', 'UTC'));
    // Half past eleven at night in UTC is the next day in Cairo.
    expect($phase->started_on?->toDateString())->toBe('2026-01-06')->and($phase->finished_on)->toBeNull();

    $update->handle($phase, 100, CarbonImmutable::parse('2026-01-20 10:00', 'UTC'));
    expect($phase->finished_on?->toDateString())->toBe('2026-01-20');

    $update->handle($phase, 90);
    expect($phase->finished_on)->toBeNull()->and($phase->started_on?->toDateString())->toBe('2026-01-06');
    expect(fn () => $update->handle($phase, 101))->toThrow(InvalidArgumentException::class);
});

it('plans a phase with its tasks', function (): void {
    $project = Support::started();
    $phase = app(PlanPhase::class)->handle($project, new PhasePlan('تكييف', now(), now()->addWeek(), [['title' => 'تمديد', 'is_done' => true]]));

    expect($project->phases()->reorder('sort', 'desc')->value('name'))->toBe('تكييف')->and($phase->tasks()->count())->toBe(1);

    app(PlanPhase::class)->handle($project, new PhasePlan('تكييف مركزي', null, null, []), $phase);
    expect($project->phases()->count())->toBe(10)->and($phase->tasks()->count())->toBe(0)->and($phase->refresh()->name)->toBe('تكييف مركزي');
});

it('moves only between states that make sense', function (): void {
    $planned = Support::planned();
    $change = app(ChangeProjectStatus::class);
    expect(projectProblem(fn () => $change->handle($planned, ProjectStatus::Active)))->toBe(ProjectProblem::NotAllowed);

    $project = Support::started();
    $change->handle($project, ProjectStatus::Completed);
    expect($project->finished_on)->not->toBeNull();
    $change->handle($project, ProjectStatus::Active);
    expect($project->finished_on)->toBeNull();
});

it('keeps problems and materials away from the customer\'s channel', function (): void {
    $project = Support::started();
    $supervisor = Support::supervisor($project);
    $heard = fn (): int => DB::table('realtime_events')->where('channel', 'project.'.$project->ulid)->count();
    $before = $heard();

    $issue = app(ReportIssue::class)->handle($project, $supervisor, (string) Str::uuid(), 'تسريب', null, now());
    app(ResolveIssue::class)->handle($issue, true, $project->manager_id);
    $material = app(RequestMaterial::class)->handle($project, $supervisor, (string) Str::uuid(), 'أسمنت', '10 شكاير', null, now());
    app(MoveMaterialRequest::class)->handle($material, MaterialStatus::Ordered);
    app(AssignProjectTeam::class)->handle($project, (int) $project->manager_id, $supervisor->id);

    expect($heard())->toBe($before)
        ->and($issue->refresh()->resolved_at)->not->toBeNull()
        ->and($material->refresh()->status)->toBe(MaterialStatus::Ordered);

    app(PostMessage::class)->handle($project, $project->customer, 'إيه الأخبار؟');
    expect($heard())->toBe($before + 1);
});

it('carries messages between the customer and the manager only', function (): void {
    $project = Support::started();
    $post = app(PostMessage::class);
    $post->handle($project, $project->customer, '  سؤال ');
    $post->handle($project, Support::manager($project), 'رد');

    expect($project->messages()->pluck('body')->all())->toBe(['سؤال', 'رد'])
        ->and(projectProblem(fn () => $post->handle($project, $project->customer, '  ')))->toBe(ProjectProblem::Empty)
        ->and(projectProblem(fn () => $post->handle($project, Support::planned()->customer, 'x')))->toBe(ProjectProblem::NotYours);

    // The answer means the question was read.
    expect($project->messages()->whereNull('read_at')->sole()->body)->toBe('رد');
    app(MarkMessagesRead::class)->handle($project, byCustomer: true);
    expect($project->messages()->whereNull('read_at')->count())->toBe(0);
    expect(DB::table('activity_log')->where('event', 'message.added')->pluck('properties')->implode(''))->not->toContain('سؤال');
});

it('tells the rest of the system about every change', function (): void {
    $project = Support::started();
    Event::fake([ProjectChanged::class]);
    app(ChangeProjectStatus::class)->handle($project, ProjectStatus::OnHold);

    Event::assertDispatched(ProjectChanged::class, fn (ProjectChanged $event): bool => $event->change === 'project.status_changed');
    expect(DB::table('activity_log')->where('event', 'project.status_changed')->count())->toBe(1);
});
