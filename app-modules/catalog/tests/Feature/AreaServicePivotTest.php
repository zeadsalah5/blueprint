<?php

declare(strict_types=1);

use Finishing\Catalog\Actions\ToggleAreaService;
use Finishing\Catalog\Data\AreaServiceData;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\AreaService;
use Finishing\Catalog\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('pairs a service with an area', function (): void {
    $area = Area::factory()->create(['slug' => 'maadi']);
    $service = Service::factory()->create(['slug' => 'apartment-finishing']);

    $pairing = app(ToggleAreaService::class)->handle(new AreaServiceData(
        areaId: $area->id,
        serviceId: $service->id,
        isActive: true,
    ));

    expect($pairing->is_active)->toBeTrue()
        ->and($pairing->landing_page_id)->toBeNull()
        ->and($service->fresh()?->areas)->toHaveCount(1)
        ->and($area->fresh()?->services)->toHaveCount(1);
});

it('upserts instead of failing on a second call', function (): void {
    $area = Area::factory()->create();
    $service = Service::factory()->create();

    app(ToggleAreaService::class)->handle(new AreaServiceData($area->id, $service->id, true));
    $pairing = app(ToggleAreaService::class)->handle(new AreaServiceData($area->id, $service->id, false));

    // The pivot has a unique index on (area_id, service_id), so an upsert is
    // the only shape that survives a double click in the admin.
    expect(AreaService::query()->count())->toBe(1)
        ->and($pairing->is_active)->toBeFalse();
});

it('carries a landing page id written by the seo module', function (): void {
    $area = Area::factory()->create();
    $service = Service::factory()->create();

    // No foreign key: landing_pages belongs to the seo module (phase 04) and
    // this module may not reach into its tables.
    $pairing = app(ToggleAreaService::class)->handle(new AreaServiceData(
        areaId: $area->id,
        serviceId: $service->id,
        isActive: true,
        landingPageId: 42,
    ));

    expect($pairing->fresh()?->landing_page_id)->toBe(42);
});

it('reads the pivot flags through the relation', function (): void {
    $area = Area::factory()->create();
    $live = Service::factory()->create(['slug' => 'live-service']);
    $off = Service::factory()->create(['slug' => 'off-service']);

    app(ToggleAreaService::class)->handle(new AreaServiceData($area->id, $live->id, true));
    app(ToggleAreaService::class)->handle(new AreaServiceData($area->id, $off->id, false));

    $services = $area->fresh()?->services->keyBy('slug');

    expect($services?->get('live-service')?->getRelationValue('pivot')?->getAttribute('is_active'))->toBe(true)
        ->and($services?->get('off-service')?->getRelationValue('pivot')?->getAttribute('is_active'))->toBe(false);
});

it('refuses a duplicate pairing written straight to the table', function (): void {
    $area = Area::factory()->create();
    $service = Service::factory()->create();

    AreaService::query()->create(['area_id' => $area->id, 'service_id' => $service->id, 'is_active' => true]);
    AreaService::query()->create(['area_id' => $area->id, 'service_id' => $service->id, 'is_active' => true]);
})->throws(QueryException::class);

it('removes the pivot row when the service is force deleted', function (): void {
    $area = Area::factory()->create();
    $service = Service::factory()->create();

    app(ToggleAreaService::class)->handle(new AreaServiceData($area->id, $service->id, true));

    $service->forceDelete();

    expect(AreaService::query()->count())->toBe(0);
});
