<?php

declare(strict_types=1);

use Finishing\Crm\Actions\SubmitLead;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Filament\Resources\LeadResource;
use Finishing\Crm\Listeners\NotifyStaffOfLead;
use Finishing\Crm\Mail\NewLeadForStaff;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

function sendLead(LeadSource $source = LeadSource::QuickForm): Lead
{
    return app(SubmitLead::class)->handle(new LeadSubmission(name: 'عميل تجربة', phone: '01000000000', source: $source));
}

it('tells everyone who may open the lead, and nobody else', function (): void {
    $manager = User::factory()->role(StaffRole::SalesManager)->create();
    $left = User::factory()->role(StaffRole::Admin)->create(['is_active' => false]);
    $editor = User::factory()->role(StaffRole::ContentEditor)->create();
    $agents = User::factory()->role(StaffRole::SalesAgent)->count(2)->create();

    $lead = sendLead();

    expect($manager->notifications()->count())->toBe(1)
        ->and($left->notifications()->count())->toBe(0)
        ->and($editor->notifications()->count())->toBe(0);

    foreach ($agents as $agent) {
        expect($agent->notifications()->count())->toBe($lead->assigned_to === $agent->id ? 1 : 0);
    }

    $data = $manager->notifications()->firstOrFail()->data;
    $text = (string) json_encode($data, JSON_UNESCAPED_UNICODE);

    expect($data['title'])->toContain($lead->reference)
        ->and(data_get($data, 'actions.0.url'))->toBe(LeadResource::getUrl('edit', ['record' => $lead], panel: 'admin'))
        ->and($text)->not->toContain('عميل تجربة')
        ->and($text)->not->toContain('01000000000');
});

it('says nothing about a lead staff typed in themselves', function (): void {
    $manager = User::factory()->role(StaffRole::Admin)->create();

    sendLead(LeadSource::Manual);

    expect($manager->notifications()->count())->toBe(0);
});

it('waits in the queue, so a form never depends on it', function (): void {
    Queue::fake();
    sendLead();

    Queue::assertPushed(CallQueuedListener::class, static fn (CallQueuedListener $job): bool => $job->class === NotifyStaffOfLead::class);
});

it('has a bell on the panel', function (): void {
    actingAs(User::factory()->role(StaffRole::Admin)->create());

    get('/admin')->assertOk()->assertSee('database-notifications', false);
});

it('emails the same people, without the visitor\'s name or number', function (): void {
    Mail::fake();
    $manager = User::factory()->role(StaffRole::SalesManager)->create();
    $left = User::factory()->role(StaffRole::Admin)->create(['is_active' => false]);
    $editor = User::factory()->role(StaffRole::ContentEditor)->create();
    $agents = User::factory()->role(StaffRole::SalesAgent)->count(2)->create();

    $lead = sendLead();

    Mail::assertQueued(NewLeadForStaff::class, static fn (NewLeadForStaff $mail): bool => $mail->hasTo($manager->email));
    Mail::assertNotQueued(NewLeadForStaff::class, static fn (NewLeadForStaff $mail): bool => $mail->hasTo($left->email) || $mail->hasTo($editor->email));

    foreach ($agents as $agent) {
        $sent = Mail::queued(NewLeadForStaff::class, static fn (NewLeadForStaff $mail): bool => $mail->hasTo($agent->email));
        expect($sent)->toHaveCount($lead->assigned_to === $agent->id ? 1 : 0);
    }

    $mail = new NewLeadForStaff($lead);
    $mail->assertHasSubject("طلب جديد {$lead->reference}");
    $mail->assertSeeInHtml(LeadResource::getUrl('edit', ['record' => $lead], panel: 'admin'));
    $mail->assertDontSeeInHtml('عميل تجربة');
    $mail->assertDontSeeInHtml('01000000000');
});

it('emails nobody about a lead staff typed in themselves', function (): void {
    Mail::fake();
    User::factory()->role(StaffRole::Admin)->create();

    sendLead(LeadSource::Manual);

    Mail::assertNothingQueued();
});
