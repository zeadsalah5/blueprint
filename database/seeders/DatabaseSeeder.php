<?php

declare(strict_types=1);

namespace Database\Seeders;

use Finishing\Catalog\Database\Seeders\CatalogSeeder;
use Finishing\Content\Database\Seeders\PageSeeder;
use Finishing\Identity\Database\Seeders\RoleSeeder;
use Finishing\Identity\Database\Seeders\SuperAdminSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SuperAdminSeeder::class,
            CatalogSeeder::class,
            PageSeeder::class,
        ]);
    }
}
