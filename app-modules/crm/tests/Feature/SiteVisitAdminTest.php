<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Filament\Resources\EngineerSlotResource;
use Finishing\Crm\Filament\Resources\Pages\EditLead;
use Finishing\Crm\Filament\Resources\Pages\ListEngineerSlots;
use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    Notification::fake();
});

/** @param  array<string, mixed>  $attributes */
function engineerSlot(array $attributes = []): EngineerSlot
{
    return EngineerSlot::factory()->create([
        'user_id' => User::factory()->role(StaffRole::SiteSupervisor)->create()->id,
        'starts_at' => now()->addDays(2)->setTime(10, 0),
        'ends_at' => now()->addDays(2)->setTime(12, 0),
        ...$attributes,
    ]);
}

it('lists the calendar for a site supervisor', function (): void {
    actingAs(User::factory()->role(StaffRole::SiteSupervisor)->create());

    $slot = engineerSlot();

    Livewire::test(ListEngineerSlots::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$slot]);
});

it('takes a typed time as cairo time', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    $engineer = User::factory()->role(StaffRole::SiteSupervisor)->create();
    $day = now('Africa/Cairo')->addDays(5)->format('Y-m-d');

    Livewire::test(ListEngineerSlots::class)
        ->callAction(TestAction::make('create')->table(), [
            'user_id' => $engineer->id,
            'starts_at' => $day.' 10:00',
            'ends_at' => $day.' 12:00',
        ])
        ->assertHasNoFormErrors();

    expect(EngineerSlot::query()->sole()->starts_at->timezone('Africa/Cairo')->format('Y-m-d H:i'))
        ->toBe($day.' 10:00');
});

it('does not let anyone move a booked window', function (): void {
    $slot = engineerSlot(['lead_id' => Lead::factory()->create()->id, 'booked_at' => now()]);

    expect(User::factory()->role(StaffRole::SalesManager)->create()->can('update', $slot))->toBeFalse();
});

it('keeps the calendar away from staff with no site role', function (): void {
    actingAs(User::factory()->role(StaffRole::ContentEditor)->create());

    expect(EngineerSlotResource::canViewAny())->toBeFalse();
});

it('books a visit from the lead screen', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    $lead = Lead::factory()->create(['email' => 'c@example.test', 'area_id' => null]);
    $slot = engineerSlot();

    Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
        ->assertSuccessful()
        ->callAction('bookVisit', ['slot' => $slot->id]);

    expect($slot->fresh()?->lead_id)->toBe($lead->id)
        ->and($lead->fresh()?->status)->toBe(LeadStatus::VisitBooked);
});

it('offers no slot that is already booked', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    $taken = engineerSlot(['lead_id' => Lead::factory()->create()->id, 'booked_at' => now()]);
    $free = engineerSlot();

    $lead = Lead::factory()->create(['area_id' => null]);

    $component = Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
        ->assertSuccessful();

    $options = new ReflectionMethod($component->instance(), 'slotOptions');
    $options->setAccessible(true);

    // A coordinator must not be shown a window somebody else already has:
    // offering it and then refusing the booking wastes a phone call with a
    // customer who has just been given a time.
    $offered = array_keys($options->invoke($component->instance()));

    expect($offered)->toContain($free->id);
    expect($offered)->not->toContain($taken->id);
});

it('cancels a booked visit from the lead screen', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    $lead = Lead::factory()->create(['area_id' => null]);
    $slot = engineerSlot();

    Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
        ->callAction('bookVisit', ['slot' => $slot->id]);

    Livewire::test(EditLead::class, ['record' => $lead->refresh()->getRouteKey()])
        ->assertSuccessful()
        ->callAction('cancelVisit');

    expect($slot->fresh()?->lead_id)->toBeNull()
        ->and($lead->fresh()?->status)->toBe(LeadStatus::Qualified);
});
