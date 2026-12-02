<?php

declare(strict_types=1);

use Finishing\Catalog\Actions\PublishArea;
use Finishing\Catalog\Models\Area;
use Finishing\Core\Events\ContentPublished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('activates an area and dispatches ContentPublished', function (): void {
    Event::fake([ContentPublished::class]);

    $area = Area::factory()->create(['slug' => 'maadi']);

    expect($area->is_active)->toBeFalse();

    app(PublishArea::class)->handle($area);

    expect($area->fresh()?->is_active)->toBeTrue();

    Event::assertDispatched(
        ContentPublished::class,
        static fn (ContentPublished $event): bool => $event->modelClass === Area::class
            && $event->type === 'area'
            && $event->slug === 'maadi'
    );
});

it('activates the ancestors so no district is orphaned', function (): void {
    $cairo = Area::factory()->create(['slug' => 'cairo']);
    $newCairo = Area::factory()->childOf($cairo)->create(['slug' => 'new-cairo']);
    $district = Area::factory()->childOf($newCairo)->create(['slug' => 'fifth-settlement']);

    app(PublishArea::class)->handle($district);

    // A live district under an inactive city would have no breadcrumb and no
    // parent landing page — the orphan page the SEO rules forbid.
    expect($district->fresh()?->is_active)->toBeTrue()
        ->and($newCairo->fresh()?->is_active)->toBeTrue()
        ->and($cairo->fresh()?->is_active)->toBeTrue();
});

it('does not activate siblings or children', function (): void {
    $cairo = Area::factory()->create(['slug' => 'cairo']);
    $newCairo = Area::factory()->childOf($cairo)->create(['slug' => 'new-cairo']);
    $sibling = Area::factory()->childOf($cairo)->create(['slug' => 'maadi']);
    $child = Area::factory()->childOf($newCairo)->create(['slug' => 'madinaty']);

    app(PublishArea::class)->handle($newCairo);

    expect($sibling->fresh()?->is_active)->toBeFalse()
        ->and($child->fresh()?->is_active)->toBeFalse();
});

it('is safe to run twice', function (): void {
    $area = Area::factory()->active()->create();

    app(PublishArea::class)->handle($area);
    app(PublishArea::class)->handle($area);

    expect($area->fresh()?->is_active)->toBeTrue();
});
