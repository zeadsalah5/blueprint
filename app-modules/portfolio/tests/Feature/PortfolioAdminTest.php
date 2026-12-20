<?php

declare(strict_types=1);

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    actingAs(User::factory()->role(StaffRole::Admin)->create());
});

it('renders every content and portfolio screen on the admin panel', function (string $path): void {
    get($path)->assertSuccessful();
})->with([
    '/admin/posts',
    '/admin/posts/create',
    '/admin/post-categories',
    '/admin/post-categories/create',
    '/admin/authors',
    '/admin/authors/create',
    '/admin/showcase-projects',
    '/admin/showcase-projects/create',
]);
