<?php

declare(strict_types=1);

use Finishing\Crm\Actions\ChangeLeadStatus;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Events\LeadStatusChanged;
use Finishing\Crm\Filament\Resources\LeadResource;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Models\LeadNote;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

it('renders the lead list for a sales manager', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    get('/admin/leads')->assertSuccessful();
});

it('renders the lead detail, keyed by ulid and not by id', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    $lead = Lead::factory()->create();

    // The ULID is the route key (HasUlid), so a URL never says how many
    // enquiries the company has had. An integer must not resolve.
    get('/admin/leads/'.$lead->ulid.'/edit')->assertSuccessful();
    get('/admin/leads/'.$lead->id.'/edit')->assertNotFound();
});

it('lets a sales agent open their own lead and not another agent one', function (): void {
    $mine = User::factory()->role(StaffRole::SalesAgent)->create();
    $theirs = User::factory()->role(StaffRole::SalesAgent)->create();

    $own = Lead::factory()->assignedTo($mine->id)->create();
    $other = Lead::factory()->assignedTo($theirs->id)->create();

    actingAs($mine);

    get('/admin/leads/'.$own->ulid.'/edit')->assertSuccessful();

    // 404 rather than 403, and that is the better answer: the query scope
    // removes the row before route binding sees it, so the panel does not
    // confirm that somebody else's lead exists at all. A 403 would.
    get('/admin/leads/'.$other->ulid.'/edit')->assertNotFound();
});

it('has a policy for notes, which is what lets the panel render them', function (): void {
    $manager = User::factory()->role(StaffRole::SalesManager)->create();
    $agent = User::factory()->role(StaffRole::SalesAgent)->create();
    $editor = User::factory()->role(StaffRole::ContentEditor)->create();

    // Filament authorises viewAny on the related model before it will render
    // a relation manager, so a missing policy hides the notes panel outright.
    expect($manager->can('viewAny', LeadNote::class))->toBeTrue()
        ->and($agent->can('viewAny', LeadNote::class))->toBeTrue()
        ->and($editor->can('viewAny', LeadNote::class))->toBeFalse();

    $lead = Lead::factory()->assignedTo($agent->id)->create();
    $note = LeadNote::factory()->create(['lead_id' => $lead->id]);

    // A note is as private as the lead it is about.
    expect($agent->can('view', $note))->toBeTrue()
        ->and(User::factory()->role(StaffRole::SalesAgent)->create()->can('view', $note))->toBeFalse();

    // And it cannot be rewritten: the timeline is the record of what was
    // known when.
    expect($manager->can('update', $note))->toBeFalse();
});

// ---- the acceptance criterion -------------------------------------------

it('shows a sales agent only the leads assigned to them', function (): void {
    $mine = User::factory()->role(StaffRole::SalesAgent)->create();
    $theirs = User::factory()->role(StaffRole::SalesAgent)->create();

    $own = Lead::factory()->assignedTo($mine->id)->create(['name' => 'عميلي أنا']);
    $other = Lead::factory()->assignedTo($theirs->id)->create(['name' => 'عميل غيري']);
    $unassigned = Lead::factory()->create(['name' => 'بلا مسؤول']);

    actingAs($mine);

    $visible = LeadResource::getEloquentQuery()->pluck('id')->all();

    // Not merely hidden behind a 403 on click: an agent must not even see the
    // row, because the name and the phone number are in the columns.
    expect($visible)->toContain($own->id)
        ->and($visible)->not->toContain($other->id)
        ->and($visible)->not->toContain($unassigned->id);
});

it('shows a sales manager every lead, assigned or not', function (): void {
    $agent = User::factory()->role(StaffRole::SalesAgent)->create();

    Lead::factory()->assignedTo($agent->id)->create();
    Lead::factory()->create();

    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    expect(LeadResource::getEloquentQuery()->count())->toBe(2);
});

it('refuses an agent access to a lead that is not theirs', function (): void {
    $mine = User::factory()->role(StaffRole::SalesAgent)->create();
    $theirs = User::factory()->role(StaffRole::SalesAgent)->create();

    $other = Lead::factory()->assignedTo($theirs->id)->create();
    $own = Lead::factory()->assignedTo($mine->id)->create();

    expect($mine->can('view', $other))->toBeFalse()
        ->and($mine->can('update', $other))->toBeFalse()
        ->and($mine->can('view', $own))->toBeTrue()
        ->and($mine->can('update', $own))->toBeTrue();
});

it('keeps deleting and reassigning to managers', function (): void {
    $agent = User::factory()->role(StaffRole::SalesAgent)->create();
    $manager = User::factory()->role(StaffRole::SalesManager)->create();

    $lead = Lead::factory()->assignedTo($agent->id)->create();

    // An agent who loses a lead marks it lost with a reason; they do not make
    // it disappear.
    expect($agent->can('delete', $lead))->toBeFalse()
        ->and($agent->can('reassign', $lead))->toBeFalse()
        ->and($manager->can('delete', $lead))->toBeTrue()
        ->and($manager->can('reassign', $lead))->toBeTrue();
});

it('keeps leads away from staff with no sales role at all', function (): void {
    $editor = User::factory()->role(StaffRole::ContentEditor)->create();
    $lead = Lead::factory()->create();

    expect($editor->can('viewAny', Lead::class))->toBeFalse()
        ->and($editor->can('view', $lead))->toBeFalse();
});

// ---- moving a lead -------------------------------------------------------

it('records a status change in the activity log and fires an event', function (): void {
    Event::fake([LeadStatusChanged::class]);

    $lead = Lead::factory()->create();

    app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Contacted);

    expect($lead->refresh()->status)->toBe(LeadStatus::Contacted);

    Event::assertDispatched(LeadStatusChanged::class, static function (LeadStatusChanged $event): bool {
        // Where it came from as well as where it went: the useful questions
        // are about the move, not the destination.
        return $event->from === LeadStatus::New->value
            && $event->to === LeadStatus::Contacted->value;
    });

    expect(DB::table('activity_log')
        ->where('subject_id', $lead->id)
        ->where('event', 'lead.status_changed')
        ->exists())->toBeTrue();
});

it('refuses to lose a lead without saying why', function (): void {
    $lead = Lead::factory()->create();

    expect(fn () => app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Lost))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Lost, '   '))
        ->toThrow(InvalidArgumentException::class);

    // A pipeline that cannot say why it loses work teaches the company nothing.
    expect($lead->refresh()->status)->toBe(LeadStatus::New);
});

it('stores the reason on a loss and clears it when the lead comes back', function (): void {
    $lead = Lead::factory()->create();

    app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Lost, 'الميزانية أقل من نطاق التنفيذ');

    expect($lead->refresh()->lost_reason)->toBe('الميزانية أقل من نطاق التنفيذ');

    app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Qualified);

    // A stale explanation must never sit on a live row.
    expect($lead->refresh()->status)->toBe(LeadStatus::Qualified)
        ->and($lead->lost_reason)->toBeNull();
});

it('does nothing when the status is already what it would be set to', function (): void {
    $lead = Lead::factory()->status(LeadStatus::Contacted)->create();

    Event::fake([LeadStatusChanged::class]);

    app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Contacted);

    Event::assertNotDispatched(LeadStatusChanged::class);
});

// ---- the timeline --------------------------------------------------------

it('keeps notes newest first, attributed to whoever wrote them', function (): void {
    $author = User::factory()->role(StaffRole::SalesAgent)->create();
    $lead = Lead::factory()->create();

    $old = LeadNote::factory()->create([
        'lead_id' => $lead->id,
        'user_id' => $author->id,
        'created_at' => now()->subDay(),
    ]);
    $new = LeadNote::factory()->create([
        'lead_id' => $lead->id,
        'user_id' => $author->id,
        'created_at' => now(),
    ]);

    expect($lead->notes()->pluck('id')->all())->toBe([$new->id, $old->id])
        ->and($new->author?->id)->toBe($author->id);
});
