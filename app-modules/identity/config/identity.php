<?php

declare(strict_types=1);

return [
    /*
     * Read by SuperAdminSeeder. Both values are intentionally empty by default:
     * the seeder aborts rather than fall back to a known credential.
     */
    'super_admin' => [
        'name' => env('ADMIN_NAME', 'Super Admin'),
        'email' => env('ADMIN_EMAIL', ''),
        'password' => env('ADMIN_PASSWORD', ''),
    ],
];
