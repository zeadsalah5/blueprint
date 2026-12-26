<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Finishing\Aftercare\Actions\CancelMaintenanceRequest;
use Finishing\Aftercare\Actions\PriceMaintenance;
use Finishing\Aftercare\Enums\AftercareFeature;
use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Filament\Pages\AftercareSettingsPage;
use Finishing\Aftercare\Filament\Resources\MaintenanceRequestResource;
use Finishing\Aftercare\Filament\Resources\Pages\CreateWarrantyTemplate;
use Finishing\Aftercare\Filament\Resources\Pages\ListMaintenanceRequests;
use Finishing\Aftercare\Filament\Resources\Pages\ViewMaintenanceRequest;
use Finishing\Aftercare\Filament\WarrantyTab;
use Finishing\Aftercare\Livewire\PortalAftercare;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Models\WarrantyTemplate;
use Finishing\Aftercare\Settings\AftercareSettings;
use Finishing\Aftercare\Tests\Support;
use Finishing\Core\Contracts\RealtimeChannel;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Projects\Filament\Resources\Pages\ViewProject;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Tests\Support as Projects;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\flushSession;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Projects::fakes();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

/** @return Testable<WarrantyTab> */
function warrantyTab(Project $project): Testable
{
    return Livewire::test(WarrantyTab::class, ['ownerRecord' => $project, 'pageClass' => ViewProject::class]);
}

it('lets an administrator write a template, look the draft over and issue it', function (): void {
    actingAs(Projects::staff(StaffRole::Admin));
    get('/admin/warranty-templates')->assertOk()->assertSee('مفيش قوالب ضمان');
    Livewire::test(CreateWarrantyTemplate::class)
        ->fillForm(['name' => 'عام', 'items' => [['name' => 'السباكة', 'months' => 12]], 'terms' => 'شروط'])
        ->call('create')->assertHasNoFormErrors();
    expect(WarrantyTemplate::query()->sole()->items)->toHaveCount(1);

    $project = Support::handedOver();
    $draft = Warranty::query()->sole();
    get('/admin/projects/'.$project->ulid)->assertOk();
    warrantyTab($project)
        ->callTableAction('edit', $draft, ['items' => [['name' => 'السباكة', 'months' => 24]], 'terms' => 'شروط'])->assertHasNoTableActionErrors()
        ->callTableAction('pdf', $draft)->assertFileDownloaded('warranty-draft.pdf')
        ->callTableAction('issue', $draft)
        ->assertTableActionHidden('edit', $draft)
        ->callTableAction('cancel', $draft->refresh(), ['reason' => 'غلط'])
        ->callTableAction('prepare');
    expect($draft->refresh()->status)->toBe(WarrantyStatus::Cancelled)->and(Warranty::count())->toBe(2);
});

it('lets only an administrator commit the company', function (): void {
    [$project, $warranty] = Support::guaranteed();

    foreach ([StaffRole::ProjectManager, StaffRole::SalesManager, StaffRole::Finance] as $role) {
        flushSession();
        actingAs($role === StaffRole::ProjectManager ? Projects::manager($project) : Projects::staff($role));
        get('/admin/warranty-templates')->assertForbidden();
        get('/admin/aftercare-settings')->assertForbidden();
        warrantyTab($project)->assertCanSeeTableRecords([$warranty])->assertTableActionHidden('cancel', $warranty)->assertTableActionVisible('pdf', $warranty);
    }
});

it('lets the project\'s manager run a repair from price to close', function (): void {
    $project = Support::handedOver();
    $request = Support::request($project, pictures: [Projects::picture()]);
    actingAs(Projects::manager($project));
    get('/admin/maintenance-requests')->assertOk()->assertSee($request->reference);
    get('/admin/maintenance-requests/'.$request->ulid)->assertOk()->assertSee('تسريب تحت الحوض');
    expect(MaintenanceRequestResource::getNavigationBadge())->toBe('1');

    $page = fn () => Livewire::test(ViewMaintenanceRequest::class, ['record' => $request->ulid]);
    $page()->assertActionHidden('schedule')->callAction('price', ['amount' => '0'])->assertHasActionErrors(['amount']);
    $page()->callAction('coverage', ['reason' => 'هدية'])->assertHasNoActionErrors();
    expect($request->refresh()->coverage)->toBe(Coverage::Covered);

    $page()->callAction('schedule', ['supervisor_id' => $project->supervisor_id, 'starts_at' => now('Africa/Cairo')->addDay()->setTime(14, 0)->format('Y-m-d H:i'), 'hours' => 2, 'instructions' => 'عمارة 5'])
        ->assertHasNoActionErrors();
    $visit = MaintenanceVisit::query()->sole();
    expect($visit->starts_at->copy()->timezone('Africa/Cairo')->format('H:i'))->toBe('14:00');

    $page()->callAction('complete', ['note' => 'تم الإصلاح', 'solved' => 'yes', 'pictures' => [UploadedFile::fake()->image('a.jpg', 300, 300)]])->assertHasNoActionErrors();
    expect($request->refresh()->status)->toBe(MaintenanceStatus::Done)->and($visit->refresh()->photos)->toHaveCount(1);
    get('/admin/maintenance-requests/'.$request->ulid)->assertOk()->assertSee('تم الإصلاح');
});

it('shows a manager only their own, and the others no buttons', function (): void {
    $project = Support::handedOver();
    $request = Support::request($project);

    actingAs(Projects::staff(StaffRole::ProjectManager));
    Livewire::test(ListMaintenanceRequests::class)->assertCanNotSeeTableRecords([$request]);
    get('/admin/maintenance-requests/'.$request->ulid)->assertNotFound();

    foreach ([StaffRole::SalesManager, StaffRole::Finance] as $role) {
        flushSession();
        actingAs(Projects::staff($role));
        Livewire::test(ViewMaintenanceRequest::class, ['record' => $request->ulid])->assertActionHidden('price')->assertActionHidden('cancel')->assertActionHidden('coverage');
    }
});

it('keeps the settings, takes only Google links, and switches with a yes', function (): void {
    actingAs(Projects::staff(StaffRole::SuperAdmin));
    get('/admin/aftercare-settings')->assertOk();
    $page = Livewire::test(AftercareSettingsPage::class);
    $page->fillForm(['review_url' => 'https://google.com.example.org/x', 'review_after_days' => 3])->call('save')->assertHasFormErrors(['review_url']);
    $page->fillForm(['review_url' => null, 'asks_reviews' => true])->call('save');
    expect(AftercareFeature::ReviewRequests->isOn())->toBeFalse();

    $page->fillForm(['review_url' => 'https://g.page/r/abc/review', 'asks_reviews' => true, 'is_open' => true, 'checks' => [['key' => 'k', 'name' => 'فحص', 'months' => 6]]])
        ->call('save')->assertHasNoFormErrors();
    expect(AftercareFeature::ReviewRequests->isOn())->toBeTrue()->and(AftercareFeature::Aftercare->isOn())->toBeTrue();
    app()->forgetInstance(AftercareSettings::class);
    expect(app(AftercareSettings::class)->checks)->toBe([['key' => 'k', 'name' => 'فحص', 'months' => 6]]);
});

it('takes a request in the portal, says first whether it is covered, and shows its progress', function (): void {
    Support::open();
    [$project, $warranty] = Support::guaranteed();
    actingAs($project->customer, 'customer');
    get('/portal/projects/'.$project->ulid)->assertOk()->assertSee((string) $warranty->reference);

    $page = Livewire::test(PortalAftercare::class, ['projectId' => $project->id])->call('start')
        ->set('item', Support::item($warranty))->assertSee(__('aftercare.willBeCovered'))
        ->set('item', 'other')->assertSee(__('aftercare.willBePaid'))
        ->set('picture', UploadedFile::fake()->image('leak.jpg', 400, 400))->assertHasNoErrors()->assertCount('pictures', 1)
        ->call('send')->assertHasErrors('description')
        ->set('description', 'الباب مش بيقفل')->call('send')->assertHasNoErrors()->assertSee('الباب مش بيقفل');

    $request = MaintenanceRequest::query()->sole();
    expect($request->photos)->toHaveCount(1);
    app(PriceMaintenance::class)->handle($request, 125_000, null);
    $page->call('$refresh')->assertSee('1,250')->call('decide', $request->ulid, 'approve')->call('confirm')->assertHasNoErrors();
    expect($request->refresh()->status)->toBe(MaintenanceStatus::Ready);
    expect(app(RealtimeChannel::class)->cursor('project.'.$project->ulid))->toBeGreaterThan(0);

    $page->call('decide', $request->ulid, 'cancel')->call('confirm');
    expect($request->refresh()->status)->toBe(MaintenanceStatus::Cancelled);
    get("/portal/projects/{$project->ulid}/warranty/{$warranty->ulid}.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('keeps one customer out of another\'s requests, photos and certificate', function (): void {
    Support::open();
    [$project, $warranty] = Support::guaranteed();
    $request = Support::request($project, pictures: [Projects::picture()]);
    $photo = '/maintenance-photo/'.$request->photos->sole()->ulid.'/400';
    get($photo)->assertNotFound();

    $other = Support::handedOver();
    actingAs($other->customer, 'customer');
    get($photo)->assertNotFound();
    get("/portal/projects/{$project->ulid}/warranty/{$warranty->ulid}.pdf")->assertNotFound();
    Livewire::test(PortalAftercare::class, ['projectId' => $project->id])->assertNotFound();
    Livewire::test(PortalAftercare::class, ['projectId' => $other->id])->call('decide', $request->ulid, 'cancel')->assertNotFound();

    flushSession();
    actingAs($project->customer, 'customer');
    get($photo)->assertOk()->assertHeader('Content-Type', 'image/webp');
    get('/maintenance-photo/'.$request->photos->sole()->ulid.'/999')->assertNotFound();
});

it('shows and serves nothing while it is closed', function (): void {
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    [$project, $warranty] = Support::guaranteed();
    $request = Support::request($project, pictures: [Projects::picture()]);
    actingAs($project->customer, 'customer');

    get('/portal/projects/'.$project->ulid)->assertOk()->assertDontSee((string) $warranty->reference)->assertDontSee(__('aftercare.title'));
    get("/portal/projects/{$project->ulid}/warranty/{$warranty->ulid}.pdf")->assertNotFound();
    get('/maintenance-photo/'.$request->photos->sole()->ulid.'/400')->assertNotFound();
    Livewire::test(PortalAftercare::class, ['projectId' => $project->id])->call('start')->assertDontSee(__('aftercare.ask'));
    // The paper in the customer's hand still works.
    get('/warranty/'.$warranty->ulid)->assertOk();
});

it('gives the supervisor their visits and takes the report and its photos once', function (): void {
    Feature::for(null)->activate(PanelFeature::FieldApp->value);
    $project = Support::handedOver();
    $visit = Support::visit($project);
    $supervisor = Projects::supervisor($project);
    $stranger = Projects::staff(StaffRole::SiteSupervisor);
    $report = ['id' => (string) Str::uuid(), 'kind' => 'visit', 'data' => json_encode(['visit' => $visit->ulid, 'at' => now()->toIso8601String(), 'note' => 'غيرنا الجلدة', 'solved' => 'yes'])];
    $photo = ['id' => (string) Str::uuid(), 'kind' => 'visit_photo', 'data' => json_encode(['parent' => $report['id'], 'position' => 0]), 'file' => UploadedFile::fake()->image('after.jpg', 500, 500)];

    actingAs($stranger);
    getJson('/field/data')->assertOk()->assertJsonCount(0, 'visits');
    postJson('/field/sync', ['id' => (string) Str::uuid()] + $report)->assertConflict();

    flushSession();
    actingAs($supervisor);
    getJson('/field/data')->assertOk()->assertJsonPath('visits.0.id', $visit->ulid)->assertJsonPath('visits.0.instructions', 'عمارة 5، الدور التالت');
    // A photo that arrives before its report has nowhere to go.
    postJson('/field/sync', $photo)->assertConflict();
    postJson('/field/sync', $report)->assertOk()->assertExactJson(['recorded' => true]);
    postJson('/field/sync', $report)->assertOk()->assertExactJson(['recorded' => false]);
    postJson('/field/sync', $photo)->assertOk();
    postJson('/field/sync', $photo)->assertOk()->assertExactJson(['recorded' => false]);
    getJson('/field/data')->assertJsonCount(0, 'visits');

    expect($visit->refresh()->note)->toBe('غيرنا الجلدة')->and($visit->photos)->toHaveCount(1)->and($visit->request->status)->toBe(MaintenanceStatus::Done);
});

it('refuses a report on a visit the office already closed', function (): void {
    Feature::for(null)->activate(PanelFeature::FieldApp->value);
    $project = Support::handedOver();
    $visit = Support::visit($project);
    app(CancelMaintenanceRequest::class)->handle($visit->request, Projects::manager($project), 'اتلغت');
    actingAs(Projects::supervisor($project));

    postJson('/field/sync', ['id' => (string) Str::uuid(), 'kind' => 'visit', 'data' => json_encode(['visit' => $visit->ulid, 'note' => 'تم', 'solved' => 'yes'])])->assertConflict();
});
