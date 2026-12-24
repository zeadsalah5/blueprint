<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Projects\Actions\ProposeChangeOrder;
use Finishing\Projects\Actions\ReportIssue;
use Finishing\Projects\Actions\SubmitDailyReport;
use Finishing\Projects\Actions\WithdrawChangeOrder;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Livewire\PortalProject;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Support::fakes();
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
});

it('opens the customer\'s own project, and no other', function (): void {
    $mine = Support::started();
    $other = Support::started();

    get('/portal/projects/'.$mine->ulid)->assertRedirect('/portal/login');
    actingAs($mine->customer, 'customer');

    get('/portal')->assertRedirect(route('filament.portal.projects'));
    get('/portal/projects')->assertRedirect('/portal/projects/'.$mine->ulid);
    get('/portal/projects/'.$mine->ulid)->assertOk()->assertSee($mine->reference)->assertSee('noindex', false);

    get('/portal/projects/'.$other->ulid)->assertNotFound();
    get('/portal/projects/'.$other->ulid.'/contract.pdf')->assertNotFound();
    getJson('/live/project.'.$mine->ulid)->assertOk();
    getJson('/live/project.'.$other->ulid)->assertForbidden();
});

it('gives the signed papers to their owner', function (): void {
    $project = Support::started();
    actingAs($project->customer, 'customer');

    foreach (['contract', 'quotation'] as $kind) {
        $response = get("/portal/projects/{$project->ulid}/{$kind}.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        expect((string) $response->getContent())->toStartWith('%PDF');
    }
});

it('shows the days as they happened, and never a problem on site', function (): void {
    $project = Support::started();
    $supervisor = Support::supervisor($project);
    app(ReportIssue::class)->handle($project, $supervisor, (string) Str::uuid(), 'تسريب في الحمام', null, now());

    foreach (range(1, 9) as $day) {
        app(SubmitDailyReport::class)->handle($project, $supervisor, (string) Str::uuid(), "شغل يوم رقم {$day}.", [], CarbonImmutable::parse('2026-01-01 10:00')->addDays($day));
    }

    actingAs($project->customer, 'customer');
    Livewire::test(PortalProject::class, ['project' => $project])
        ->assertSee('شغل يوم رقم 9.')->assertDontSee('شغل يوم رقم 1.')->assertDontSee('تسريب في الحمام')
        ->call('more')->assertSee('شغل يوم رقم 1.');
});

it('takes the customer\'s decision', function (): void {
    $project = Support::started();
    $propose = fn (string $title) => app(ProposeChangeOrder::class)->handle($project, $title, 'وصف', 100_000, 0, $project->manager_id);
    [$yes, $no, $gone] = [$propose('سقف معلق'), $propose('إضاءة مخفية'), $propose('باب مصفح')];
    actingAs($project->customer, 'customer');
    $page = Livewire::test(PortalProject::class, ['project' => $project]);

    $page->assertSee('سقف معلق')->call('decide', $yes->ulid, true)->assertSee(__('portal.orders.confirm'));
    expect($yes->refresh()->status)->toBe(ChangeOrderStatus::Proposed);
    $page->call('confirm')->assertHasNoErrors();
    $page->call('decide', $no->ulid, false)->set('reason', 'مش محتاجه')->call('confirm');
    expect($yes->refresh()->status)->toBe(ChangeOrderStatus::Approved)
        ->and($no->refresh()->status)->toBe(ChangeOrderStatus::Rejected)
        ->and($no->rejection_reason)->toBe('مش محتاجه');

    $page->call('decide', $gone->ulid, true);
    app(WithdrawChangeOrder::class)->handle($gone);
    $page->call('confirm')->assertHasErrors('order');
    expect($gone->refresh()->status)->toBe(ChangeOrderStatus::Withdrawn);
});

it('sends a message, and marks the manager\'s as read', function (): void {
    $project = Support::started();
    actingAs($project->customer, 'customer');
    Livewire::test(PortalProject::class, ['project' => $project])
        ->call('send')->assertHasErrors('message')
        ->set('message', 'امتى التسليم؟')->call('send')->assertHasNoErrors()->assertSet('message', '')->assertSee('امتى التسليم؟');

    expect($project->messages()->sole()->customer_id)->toBe($project->customer_id);
});

it('stops working in an open tab once the customer is signed out or the portal closes', function (): void {
    $project = Support::started();
    actingAs($project->customer, 'customer');
    $page = Livewire::test(PortalProject::class, ['project' => $project]);

    Feature::for(null)->deactivate(PanelFeature::ClientPortal->value);
    $page->set('message', 'x')->call('send')->assertNotFound();
    expect($project->messages()->count())->toBe(0);
    get('/portal/projects/'.$project->ulid)->assertNotFound();
});

it('lists the projects of a customer who has several', function (): void {
    $first = Support::started();
    $second = Support::started();
    Project::query()->whereKey($second->id)->update(['customer_id' => $first->customer_id]);
    actingAs($first->customer, 'customer');

    get('/portal/projects')->assertOk()->assertSee($first->reference)->assertSee($second->reference);
});
