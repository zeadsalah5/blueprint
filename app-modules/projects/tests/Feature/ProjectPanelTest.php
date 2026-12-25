<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\User;
use Finishing\Projects\Actions\ApproveChangeOrder;
use Finishing\Projects\Actions\PostMessage;
use Finishing\Projects\Actions\ReportIssue;
use Finishing\Projects\Actions\RequestMaterial;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Enums\MaterialStatus;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Filament\RelationManagers\ChangeOrdersRelationManager;
use Finishing\Projects\Filament\RelationManagers\IssuesRelationManager;
use Finishing\Projects\Filament\RelationManagers\MaterialsRelationManager;
use Finishing\Projects\Filament\RelationManagers\MessagesRelationManager;
use Finishing\Projects\Filament\RelationManagers\PhasesRelationManager;
use Finishing\Projects\Filament\Resources\Pages\CreatePhaseTemplate;
use Finishing\Projects\Filament\Resources\Pages\ListProjects;
use Finishing\Projects\Filament\Resources\Pages\ViewProject;
use Finishing\Projects\Filament\Resources\ProjectResource;
use Finishing\Projects\Models\PhaseTemplate;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Support::fakes();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

/**
 * @param  class-string<Component>  $tab
 * @return Testable<Component>
 */
function projectTab(string $tab, Project $project): Testable
{
    return Livewire::test($tab, ['ownerRecord' => $project, 'pageClass' => ViewProject::class]);
}

it('shows a project manager their own projects only', function (): void {
    $mine = Support::started();
    $other = Support::started();
    actingAs(Support::manager($mine));

    Livewire::test(ListProjects::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$other]);
    get(ProjectResource::getUrl('view', ['record' => $mine]))->assertOk();
    get(ProjectResource::getUrl('view', ['record' => $other]))->assertNotFound();
});

it('starts a project from the panel', function (): void {
    $project = Support::planned();
    $manager = Support::staff(StaffRole::ProjectManager);
    $supervisor = Support::staff(StaffRole::SiteSupervisor);
    actingAs(Support::staff(StaffRole::Admin));

    Livewire::test(ViewProject::class, ['record' => $project->getRouteKey()])
        ->callAction('start', ['manager_id' => $manager->id, 'supervisor_id' => $supervisor->id, 'planned_start' => '2026-01-01', 'planned_end' => '2026-02-01'])
        ->assertHasNoFormErrors();

    expect($project->refresh()->status)->toBe(ProjectStatus::Active)->and($project->phases()->count())->toBe(9);
});

it('lets the project manager run it, and the rest of the office only look', function (): void {
    $project = Support::started();
    $phase = $project->phases()->firstOrFail();
    $material = app(RequestMaterial::class)->handle($project, Support::supervisor($project), (string) Str::uuid(), 'جبس', '5 شكاير', null, now());
    $issue = app(ReportIssue::class)->handle($project, Support::supervisor($project), (string) Str::uuid(), 'تسريب', null, now());

    actingAs(Support::staff(StaffRole::Finance));
    projectTab(PhasesRelationManager::class, $project)->assertTableActionHidden('progress', $phase);
    projectTab(ChangeOrdersRelationManager::class, $project)->assertTableActionHidden('propose');
    Livewire::test(ViewProject::class, ['record' => $project->getRouteKey()])->assertActionHidden('hold')->assertActionHidden('team');

    actingAs(Support::manager($project));
    projectTab(PhasesRelationManager::class, $project)->callTableAction('progress', $phase, ['progress' => 60]);
    projectTab(PhasesRelationManager::class, $project)->callTableAction('plan', $phase, ['name' => 'هدم', 'tasks' => [['title' => 'نقل المخلفات', 'is_done' => true]]])->assertHasNoTableActionErrors();
    projectTab(MaterialsRelationManager::class, $project)->callTableAction('move', $material, ['status' => 'delivered']);
    projectTab(IssuesRelationManager::class, $project)->callTableAction('resolve', $issue);
    Livewire::test(ViewProject::class, ['record' => $project->getRouteKey()])->assertActionHidden('team')->callAction('hold');

    expect($phase->refresh()->progress)->toBe(60)->and($phase->name)->toBe('هدم')->and($phase->tasks()->count())->toBe(1)
        ->and($material->refresh()->status)->toBe(MaterialStatus::Delivered)
        ->and($issue->refresh()->resolved_at)->not->toBeNull()
        ->and($project->refresh()->status)->toBe(ProjectStatus::OnHold);
});

it('proposes extra work in pounds, and offers "done" only after the approval', function (): void {
    $project = Support::started();
    actingAs(Support::manager($project));
    $tab = projectTab(ChangeOrdersRelationManager::class, $project);
    $tab->callTableAction('propose', null, ['title' => 'سقف', 'description' => 'وصف', 'amount' => '0', 'extra_days' => 0])->assertHasTableActionErrors(['amount']);

    $tab = projectTab(ChangeOrdersRelationManager::class, $project);
    $tab->callTableAction('propose', null, ['title' => 'سقف', 'description' => 'وصف', 'amount' => '7500.5', 'extra_days' => 3])->assertHasNoTableActionErrors();
    $order = $project->changeOrders()->sole();
    expect($order->amount)->toBe(750_050);
    $tab->assertTableActionHidden('execute', $order);

    app(ApproveChangeOrder::class)->handle($order, Support::answer($project));
    projectTab(ChangeOrdersRelationManager::class, $project)->callTableAction('execute', $order->refresh());
    expect($order->refresh()->status)->toBe(ChangeOrderStatus::Executed);
});

it('answers the customer, and counts a message read only when the manager opens it', function (): void {
    $project = Support::started();
    app(PostMessage::class)->handle($project, $project->customer, 'سؤال');

    actingAs(Support::staff(StaffRole::Finance));
    projectTab(MessagesRelationManager::class, $project)->assertSee('سؤال');
    expect($project->messages()->whereNull('read_at')->count())->toBe(1);

    actingAs(Support::manager($project));
    projectTab(MessagesRelationManager::class, $project)->callTableAction('reply', null, ['body' => 'الرد']);
    expect($project->messages()->whereNull('read_at')->sole()->body)->toBe('الرد');
});

it('opens every tab', function (): void {
    $project = Support::started();
    actingAs(Support::manager($project));

    foreach (ProjectResource::getRelations() as $tab) {
        projectTab($tab, $project)->assertOk();
    }
});

it('makes a phase template', function (): void {
    actingAs(User::factory()->role(StaffRole::Admin)->create());
    Livewire::test(CreatePhaseTemplate::class)
        ->fillForm(['name' => 'فيلات', 'phases' => [['name' => 'واجهات', 'tasks' => ['سقالات']]]])
        ->call('create')->assertHasNoFormErrors();

    expect(PhaseTemplate::query()->where('name', 'فيلات')->sole()->phases)->toBe([['name' => 'واجهات', 'tasks' => ['سقالات']]]);
});

it('corrects the customer\'s email, which is the administrators\' to do', function (): void {
    $project = Support::started();
    Customer::factory()->create(['email' => 'taken@example.test']);

    actingAs(Support::manager($project));
    Livewire::test(ViewProject::class, ['record' => $project->getRouteKey()])->assertActionHidden('email');

    actingAs(Support::staff(StaffRole::Admin));
    $page = Livewire::test(ViewProject::class, ['record' => $project->getRouteKey()]);
    $page->callAction('email', ['email' => 'taken@example.test'])->assertNotified('الإيميل ده مسجّل لعميل تاني');
    expect($project->customer->refresh()->email)->not->toBe('taken@example.test');

    Livewire::test(ViewProject::class, ['record' => $project->getRouteKey()])
        ->callAction('email', ['email' => 'right@example.test'])->assertHasNoFormErrors()->assertSee('right@example.test');
    expect($project->customer->refresh()->email)->toBe('right@example.test');
});
