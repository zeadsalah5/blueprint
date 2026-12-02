<?php

declare(strict_types=1);

namespace Finishing\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The catalog module's entry point, called from the root DatabaseSeeder so the
 * app seeder never has to know which seeders this module owns.
 *
 * Order matters: areas are independent, but services need their categories, and
 * the area x service pivot is left empty on purpose — which services the
 * company offers where is a commercial decision taken from /admin, not a
 * default.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AreaSeeder::class,
            FinishingLevelSeeder::class,
            ServiceCatalogSeeder::class,
        ]);
    }
}
