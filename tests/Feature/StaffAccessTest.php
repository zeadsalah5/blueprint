<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Pages\SettingsPage;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

/** What each role finds in the admin panel, by the last part of the address. */
dataset('screens', [
    'content' => [['services', 'areas', 'landing-pages', 'posts', 'authors', 'homepage'], [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::SeoManager, StaffRole::ContentEditor]],
    'materials' => [['materials', 'brands'], [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::SeoManager, StaffRole::ContentEditor, StaffRole::SalesManager]],
    'case studies' => [['showcase-projects'], [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::SeoManager, StaffRole::ContentEditor, StaffRole::ProjectManager]],
    'seo' => [['redirects', 'keyword-clusters', 'not-found-hits', 'seo-settings'], [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::SeoManager]],
    'company' => [['company', 'payment-settings'], [StaffRole::SuperAdmin, StaffRole::Admin]],
    'dues' => [['dues'], [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::Finance]],
]);

it('opens a screen only to the people whose job it is', function (array $screens, array $allowed): void {
    foreach (StaffRole::adminPanel() as $role) {
        // One person signing in after another, not a session changing hands,
        // which Filament rightly ends.
        Session::flush();
        actingAs(User::factory()->role($role)->create());

        foreach ($screens as $screen) {
            $status = get('/admin/'.$screen)->getStatusCode();

            expect([$role->value, $screen, $status])->toBe([$role->value, $screen, in_array($role, $allowed, true) ? 200 : 403]);
        }
    }
})->with('screens');

it('has no screen that forgot to say who may open it', function (): void {
    $panel = Filament::getPanel('admin');

    // Filament treats a model with no policy as open to everyone.
    foreach ($panel->getResources() as $resource) {
        expect([$resource, Gate::getPolicyFor($resource::getModel()) !== null])->toBe([$resource, true]);
    }

    foreach ($panel->getPages() as $page) {
        if (is_subclass_of($page, SettingsPage::class)) {
            $declares = (new ReflectionMethod($page, 'canAccess'))->getDeclaringClass()->getName();
            expect($declares)->toBe($page);
        }
    }
});

it('offers two-step sign-in on the profile page without forcing it by default', function (): void {
    actingAs(User::factory()->role(StaffRole::Admin)->create());

    expect(config('security.require_staff_2fa'))->toBeFalse();
    get('/admin/profile')->assertOk()->assertSee(__('filament-panels::auth/multi-factor/app/provider.management_schema.actions.label'));
    get('/admin')->assertOk();
});

it('keeps the second factor encrypted, and never prints it', function (): void {
    $user = User::factory()->role(StaffRole::Admin)->create();
    $user->saveAppAuthenticationSecret('SECRETSECRET');
    $user->saveAppAuthenticationRecoveryCodes(['one', 'two']);

    $stored = DB::table('users')->where('id', $user->id)->value('app_authentication_secret');

    expect($stored)->not->toContain('SECRETSECRET')
        ->and($user->refresh()->getAppAuthenticationSecret())->toBe('SECRETSECRET')
        ->and($user->toArray())->not->toHaveKeys(['app_authentication_secret', 'app_authentication_recovery_codes']);

    expect(Artisan::call('staff:reset-2fa', ['email' => $user->email]))->toBe(0)
        ->and($user->refresh()->getAppAuthenticationSecret())->toBeNull();
});

it('adds a member of staff with one role', function (): void {
    expect(Artisan::call('staff:add', ['email' => 'mona@example.test', 'name' => 'Mona', 'role' => 'sales_agent']))->toBe(0);

    $user = User::query()->where('email', 'mona@example.test')->sole();
    expect($user->getRoleNames()->all())->toBe(['sales_agent']);

    expect(Artisan::call('staff:add', ['email' => 'mona@example.test', 'name' => 'Mona', 'role' => 'sales_agent']))->toBe(1)
        ->and(Artisan::call('staff:add', ['email' => 'x@example.test', 'name' => 'X', 'role' => 'owner']))->toBe(1);
});
