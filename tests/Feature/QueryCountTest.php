<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\get;

/** How many queries one page takes. */
function queriesFor(string $path): int
{
    // What the first request leaves behind in the container would hide queries.
    app()->forgetScopedInstances();
    DB::flushQueryLog();
    DB::enableQueryLog();
    get($path)->assertOk();

    return count(DB::getQueryLog());
}

it('does not run more queries as the catalogue grows', function (string $path): void {
    $category = ServiceCategory::factory()->published()->create();
    $cairo = Area::factory()->active()->create();
    $grow = static function (int $count) use ($category, $cairo): void {
        Service::factory()->published()->count($count)->create(['service_category_id' => $category->id]);
        Area::factory()->active()->childOf($cairo)->count($count)->create();
    };

    $grow(2);
    queriesFor($path);
    $small = queriesFor($path);

    $grow(8);

    expect(queriesFor($path))->toBeLessThanOrEqual($small);
})->with(['/', '/services', '/areas', '/quote', '/contact']);
