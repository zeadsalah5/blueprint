<?php

declare(strict_types=1);

namespace Finishing\Identity\Database\Seeders;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates the first super admin from .env.
 *
 * There is deliberately no fallback password. A seeded default credential is
 * the single most common way a Laravel deployment gets taken over, so this
 * aborts loudly instead of inventing one.
 */
final class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('identity.super_admin.email', '');
        $password = (string) config('identity.super_admin.password', '');
        $name = (string) config('identity.super_admin.name', 'Super Admin');

        if ($email === '' || $password === '') {
            throw new RuntimeException(
                'ADMIN_EMAIL and ADMIN_PASSWORD must be set in .env before seeding the super admin. '
                .'Choose the password yourself; nothing here will generate one for you.'
            );
        }

        if (mb_strlen($password) < 12) {
            throw new RuntimeException('ADMIN_PASSWORD must be at least 12 characters.');
        }

        $user = User::withTrashed()->firstOrNew(['email' => $email]);

        $user->fill([
            'name' => $name,
            'password' => $password, // hashed by the model cast
            'is_active' => true,
        ]);
        $user->email_verified_at ??= now();
        $user->deleted_at = null;
        $user->save();

        $user->syncRoles([StaffRole::SuperAdmin->value]);

        $this->command?->info("Super admin ready: {$email}");
    }
}
