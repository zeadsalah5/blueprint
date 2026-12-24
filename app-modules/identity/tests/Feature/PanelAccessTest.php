<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

it('lets an admin into the admin panel', function (): void {
    $user = User::factory()->role(StaffRole::Admin)->create();

    expect($user->canAccessPanel(Filament::getPanels()['admin']))->toBeTrue();
});

it('keeps a site supervisor out of the admin panel', function (): void {
    // A supervisor works from /field only. This is the rule that stops a phone
    // on a building site from reaching the CRM.
    $user = User::factory()->role(StaffRole::SiteSupervisor)->create();

    expect($user->canAccessPanel(Filament::getPanels()['admin']))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanels()['field']))->toBeTrue();
});

it('keeps a sales agent out of the field panel', function (): void {
    $user = User::factory()->role(StaffRole::SalesAgent)->create();

    expect($user->canAccessPanel(Filament::getPanels()['admin']))->toBeTrue()
        ->and($user->canAccessPanel(Filament::getPanels()['field']))->toBeFalse();
});

it('keeps every staff member out of the customer portal', function (StaffRole $role): void {
    $user = User::factory()->role($role)->create();

    expect($user->canAccessPanel(Filament::getPanels()['portal']))->toBeFalse();
})->with(StaffRole::cases());

it('keeps a customer out of admin and field', function (): void {
    $customer = Customer::factory()->create();

    expect($customer->canAccessPanel(Filament::getPanels()['portal']))->toBeTrue()
        ->and($customer->canAccessPanel(Filament::getPanels()['admin']))->toBeFalse()
        ->and($customer->canAccessPanel(Filament::getPanels()['field']))->toBeFalse();
});

it('locks out a deactivated user even with the right role', function (): void {
    $user = User::factory()->inactive()->role(StaffRole::SuperAdmin)->create();

    expect($user->canAccessPanel(Filament::getPanels()['admin']))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanels()['field']))->toBeFalse();
});

it('locks out a deactivated customer', function (): void {
    $customer = Customer::factory()->inactive()->create();

    expect($customer->canAccessPanel(Filament::getPanels()['portal']))->toBeFalse();
});

it('gives a user with no role at all nothing', function (): void {
    $user = User::factory()->create();

    expect($user->canAccessPanel(Filament::getPanels()['admin']))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanels()['field']))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanels()['portal']))->toBeFalse();
});

it('refuses an unauthenticated visitor at every panel', function (string $path): void {
    foreach (PanelFeature::cases() as $feature) {
        Feature::for(null)->activate($feature->value);
    }

    get($path)->assertRedirect();
})->with(['/admin', '/portal', '/field']);

it('does not let a staff session satisfy the customer guard', function (): void {
    // Separate guards are the point: signing in as staff must leave the
    // customer guard empty, so /portal stays shut.
    $user = User::factory()->role(StaffRole::SuperAdmin)->create();

    actingAs($user, 'web');

    expect(auth()->guard('web')->check())->toBeTrue()
        ->and(auth()->guard('customer')->check())->toBeFalse();
});

it('does not let a customer session satisfy the staff guard', function (): void {
    $customer = Customer::factory()->create();

    actingAs($customer, 'customer');

    expect(auth()->guard('customer')->check())->toBeTrue()
        ->and(auth()->guard('web')->check())->toBeFalse();
});

it('gives every user a ulid used as the route key', function (): void {
    $user = User::factory()->create();

    expect($user->ulid)->not->toBeEmpty()
        ->and(mb_strlen($user->ulid))->toBe(26)
        ->and($user->getRouteKeyName())->toBe('ulid')
        ->and($user->getRouteKey())->toBe($user->ulid);
});

it('gives every customer a ulid used as the route key', function (): void {
    $customer = Customer::factory()->create();

    expect($customer->ulid)->not->toBeEmpty()
        ->and(mb_strlen($customer->ulid))->toBe(26)
        ->and($customer->getRouteKey())->toBe($customer->ulid);
});
