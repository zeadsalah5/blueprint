<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| ADR 26 is only worth anything if the database enforces it
|--------------------------------------------------------------------------
|
| The reason for one shared Latin slug instead of a slug per locale is that a
| single column takes a real unique index, which a JSON translatable column
| cannot on MySQL or MariaDB. These tests assert the index exists by making the
| server reject the duplicate, not by trusting a validation rule in a form.
|
| They also run against a real MySQL-compatible server rather than sqlite
| (ADR 25), so a difference between MariaDB locally and MySQL 8 in CI shows up
| here.
|
*/

it('refuses a duplicate area slug at the database level', function (): void {
    Area::factory()->create(['slug' => 'maadi']);

    Area::factory()->create(['slug' => 'maadi']);
})->throws(QueryException::class);

it('refuses a duplicate service slug at the database level', function (): void {
    Service::factory()->create(['slug' => 'apartment-finishing']);

    Service::factory()->create(['slug' => 'apartment-finishing']);
})->throws(QueryException::class);

it('frees a slug only when the row is really gone, not when soft deleted', function (): void {
    // A soft-deleted row keeps its slug, so re-using it needs a force delete.
    // Phase 04's redirect manager depends on this: the old path must stay
    // resolvable to one row.
    $area = Area::factory()->create(['slug' => 'dokki']);
    $area->delete();

    expect(Area::withTrashed()->where('slug', 'dokki')->count())->toBe(1);

    $failed = false;

    try {
        Area::factory()->create(['slug' => 'dokki']);
    } catch (QueryException) {
        $failed = true;
    }

    expect($failed)->toBeTrue();

    $area->forceDelete();

    Area::factory()->create(['slug' => 'dokki']);

    expect(Area::where('slug', 'dokki')->count())->toBe(1);
});
