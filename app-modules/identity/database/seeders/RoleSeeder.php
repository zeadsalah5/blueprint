<?php

declare(strict_types=1);

namespace Finishing\Identity\Database\Seeders;

use Finishing\Identity\Enums\StaffRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the nine staff roles (ADR 7) on the web guard.
 *
 * Idempotent: safe to run on every deploy. Roles are never deleted here, so a
 * role removed from the enum has to be retired deliberately rather than by a
 * seeder quietly dropping it and orphaning its assignments.
 */
final class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (StaffRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        $this->command?->info('Roles ready: '.implode(', ', StaffRole::values()));
    }
}
