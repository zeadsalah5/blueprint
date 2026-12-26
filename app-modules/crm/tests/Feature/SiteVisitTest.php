<?php

declare(strict_types=1);

use Finishing\Crm\Actions\BookSiteVisit;
use Finishing\Crm\Actions\ReleaseSiteVisit;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Events\LeadStatusChanged;
use Finishing\Crm\Events\SiteVisitBooked;
use Finishing\Crm\Events\SiteVisitReleased;
use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Tests\Support as Messages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    Mail::fake();
});

/** @param  array<string, mixed>  $attributes */
function freeSlot(array $attributes = []): EngineerSlot
{
    return EngineerSlot::factory()->create([
        'user_id' => User::factory()->role(StaffRole::SiteSupervisor)->create()->id,
        'starts_at' => now()->addDays(3)->setTime(10, 0),
        'ends_at' => now()->addDays(3)->setTime(12, 0),
        ...$attributes,
    ]);
}

it('books a slot and moves the lead to visit booked', function (): void {
    $lead = Lead::factory()->create(['email' => 'customer@example.test']);
    $slot = freeSlot();

    $booked = app(BookSiteVisit::class)->handle($lead, $slot);

    expect($booked->lead_id)->toBe($lead->id)
        ->and($booked->booked_at)->not->toBeNull()
        ->and($lead->fresh()?->status)->toBe(LeadStatus::VisitBooked);
});

it('refuses a slot another lead already took', function (): void {
    $slot = freeSlot();
    $first = Lead::factory()->create();
    $second = Lead::factory()->create();

    app(BookSiteVisit::class)->handle($first, $slot);

    // The database is the arbiter, not a read-then-write in PHP: two
    // coordinators opening the same slot is the ordinary case.
    expect(fn () => app(BookSiteVisit::class)->handle($second, $slot->refresh()))
        ->toThrow(RuntimeException::class, 'just been taken');

    expect($slot->fresh()?->lead_id)->toBe($first->id)
        ->and($second->fresh()?->status)->not->toBe(LeadStatus::VisitBooked);
});

it('refuses a slot in the past', function (): void {
    $slot = freeSlot(['starts_at' => now()->subHour(), 'ends_at' => now()]);

    expect(fn () => app(BookSiteVisit::class)->handle(Lead::factory()->create(), $slot))
        ->toThrow(RuntimeException::class, 'already passed');
});

it('confirms the booking to a customer who gave an email', function (): void {
    $lead = Lead::factory()->create(['email' => 'customer@example.test']);

    app(BookSiteVisit::class)->handle($lead, freeSlot());

    $mail = Messages::mail(MessageKind::VisitBooked);
    expect($mail->hasTo('customer@example.test'))->toBeTrue()->and($mail->render())->toContain($lead->reference);
});

it('reports that a customer with no email could not be told', function (): void {
    // Email is the only way out (ADR 153), so a phone-only lead cannot be
    // reached — the event says so, and the panel warns a human.
    $lead = Lead::factory()->create(['email' => null, 'phone' => '01012345678']);

    Event::fake([SiteVisitBooked::class]);

    app(BookSiteVisit::class)->handle($lead, freeSlot());

    Event::assertDispatched(
        SiteVisitBooked::class,
        static fn (SiteVisitBooked $e): bool => $e->customerNotified === false
    );
});

it('hands the slot back and returns the lead to qualified', function (): void {
    Event::fake([SiteVisitReleased::class]);

    $lead = Lead::factory()->create();
    $slot = freeSlot();

    app(BookSiteVisit::class)->handle($lead, $slot);
    $released = app(ReleaseSiteVisit::class)->handle($slot->refresh());

    expect($released->lead_id)->toBeNull()
        ->and($released->booked_at)->toBeNull()
        ->and($lead->fresh()?->status)->toBe(LeadStatus::Qualified);

    Event::assertDispatched(SiteVisitReleased::class);
});

it('leaves a won lead alone when its visit is cancelled', function (): void {
    $lead = Lead::factory()->create();
    $slot = freeSlot();

    app(BookSiteVisit::class)->handle($lead, $slot);
    $lead->forceFill(['status' => LeadStatus::Won])->save();

    app(ReleaseSiteVisit::class)->handle($slot->refresh());

    // Cancelling one visit must not drag a signed customer backwards.
    expect($lead->fresh()?->status)->toBe(LeadStatus::Won);
});

it('refuses to release a slot nobody booked', function (): void {
    expect(fn () => app(ReleaseSiteVisit::class)->handle(freeSlot()))
        ->toThrow(RuntimeException::class, 'not booked');
});

it('reminds only the visits inside the next day', function (): void {
    $soon = freeSlot(['starts_at' => now()->addHours(18), 'ends_at' => now()->addHours(20)]);
    $later = freeSlot(['starts_at' => now()->addDays(5), 'ends_at' => now()->addDays(5)->addHours(2)]);

    foreach ([$soon, $later] as $slot) {
        app(BookSiteVisit::class)->handle(
            Lead::factory()->create(['email' => 'c@example.test']),
            $slot
        );
    }

    expect(Artisan::call('crm:send-visit-reminders'))->toBe(0);

    expect(Messages::mails(MessageKind::VisitReminder))->toHaveCount(1);

    expect($soon->fresh()?->reminded_at)->not->toBeNull()
        ->and($later->fresh()?->reminded_at)->toBeNull();
});

it('writes to an english customer in english', function (): void {
    $lead = Lead::factory()->create(['email' => 'c@example.test', 'locale' => 'en']);

    app(BookSiteVisit::class)->handle($lead, freeSlot());

    $mail = Messages::mail(MessageKind::VisitBooked);
    expect($mail->locale)->toBe('en')->and($mail->render())->toContain('Hello');
});

it('reminds a visit once only', function (): void {
    $slot = freeSlot(['starts_at' => now()->addHours(18), 'ends_at' => now()->addHours(20)]);

    app(BookSiteVisit::class)->handle(Lead::factory()->create(['email' => 'c@example.test']), $slot);

    Artisan::call('crm:send-visit-reminders');
    Artisan::call('crm:send-visit-reminders');

    // Stamped before sending, because this runs from cron every morning and a
    // refusing mail server must not mean the backlog is retried forever.
    expect(Messages::mails(MessageKind::VisitReminder))->toHaveCount(1);
});

it('sends nothing for a visit that is already over', function (): void {
    $slot = freeSlot();
    app(BookSiteVisit::class)->handle(Lead::factory()->create(['email' => 'c@example.test']), $slot);

    travelTo(now()->addDays(4));

    expect(Artisan::call('crm:send-visit-reminders'))->toBe(0);

    expect(Messages::mails(MessageKind::VisitReminder))->toBeEmpty();
});

it('records the booking as a pipeline move, not a bare update', function (): void {
    Event::fake([LeadStatusChanged::class]);

    $lead = Lead::factory()->create();

    app(BookSiteVisit::class)->handle($lead, freeSlot());

    // A status change belongs to one action, so the booking reaches the
    // activity log and the domain event like every other pipeline move
    // (CLAUDE.md). A raw save here left a bare "updated" entry instead.
    Event::assertDispatched(
        LeadStatusChanged::class,
        static fn (LeadStatusChanged $e): bool => $e->to === LeadStatus::VisitBooked->value
    );
});
