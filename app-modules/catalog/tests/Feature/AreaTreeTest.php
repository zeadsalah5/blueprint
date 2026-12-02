<?php

declare(strict_types=1);

use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Models\Area;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reads children one level down', function (): void {
    $cairo = Area::factory()->create(['slug' => 'cairo']);
    $newCairo = Area::factory()->childOf($cairo)->create(['slug' => 'new-cairo']);
    Area::factory()->childOf($cairo)->create(['slug' => 'maadi']);

    // A district is a grandchild, so it must not appear in children().
    Area::factory()->childOf($newCairo)->create(['slug' => 'fifth-settlement']);

    expect($cairo->children)->toHaveCount(2)
        ->and($cairo->children->pluck('slug')->sort()->values()->all())
        ->toBe(['maadi', 'new-cairo']);
});

it('walks the whole subtree with descendants', function (): void {
    $cairo = Area::factory()->create(['slug' => 'cairo']);
    $newCairo = Area::factory()->childOf($cairo)->create(['slug' => 'new-cairo']);
    Area::factory()->childOf($cairo)->create(['slug' => 'maadi']);
    Area::factory()->childOf($newCairo)->create(['slug' => 'fifth-settlement']);
    Area::factory()->childOf($newCairo)->create(['slug' => 'madinaty']);

    expect($cairo->descendants()->pluck('slug')->sort()->values()->all())
        ->toBe(['fifth-settlement', 'maadi', 'madinaty', 'new-cairo'])
        ->and($newCairo->descendants())->toHaveCount(2)
        // A leaf has no descendants and does not include itself.
        ->and($newCairo->children->first()?->descendants())->toHaveCount(0);
});

it('lists ancestors nearest first', function (): void {
    $cairo = Area::factory()->create(['slug' => 'cairo']);
    $newCairo = Area::factory()->childOf($cairo)->create(['slug' => 'new-cairo']);
    $district = Area::factory()->childOf($newCairo)->create(['slug' => 'fifth-settlement']);

    expect($district->ancestors()->pluck('slug')->all())->toBe(['new-cairo', 'cairo'])
        ->and($cairo->ancestors())->toHaveCount(0);
});

it('returns only active areas from the public scope', function (): void {
    Area::factory()->create(['slug' => 'inactive-one']);
    Area::factory()->create(['slug' => 'inactive-two']);
    Area::factory()->active()->create(['slug' => 'live-one']);

    expect(Area::active()->pluck('slug')->all())->toBe(['live-one'])
        ->and(Area::count())->toBe(3);
});

it('filters by level', function (): void {
    $governorate = Area::factory()->create(['slug' => 'giza']);
    Area::factory()->childOf($governorate)->create(['slug' => 'dokki']);
    Area::factory()->childOf($governorate)->create(['slug' => 'haram']);

    expect(Area::ofLevel(AreaLevel::Governorate)->count())->toBe(1)
        ->and(Area::ofLevel(AreaLevel::City)->count())->toBe(2)
        ->and(Area::ofLevel(AreaLevel::District)->count())->toBe(0);
});

it('indents the admin label by depth', function (): void {
    $cairo = Area::factory()->create(['slug' => 'cairo', 'name' => ['ar' => 'القاهرة', 'en' => 'Cairo']]);
    $newCairo = Area::factory()->childOf($cairo)->create([
        'slug' => 'new-cairo',
        'name' => ['ar' => 'القاهرة الجديدة', 'en' => 'New Cairo'],
    ]);
    $district = Area::factory()->childOf($newCairo)->create([
        'slug' => 'fifth-settlement',
        'name' => ['ar' => 'التجمع الخامس', 'en' => 'Fifth Settlement'],
    ]);

    expect($cairo->indentedName('ar'))->toBe('القاهرة')
        ->and($newCairo->indentedName('ar'))->toBe('— القاهرة الجديدة')
        ->and($district->indentedName('ar'))->toBe('— — التجمع الخامس');
});

it('keeps one shared slug across both locales', function (): void {
    // ADR 26: the slug is a single Latin column, not a translatable one, so
    // both languages resolve the same path.
    $area = Area::factory()->create([
        'slug' => 'maadi',
        'name' => ['ar' => 'المعادي', 'en' => 'Maadi'],
    ]);

    expect($area->getTranslation('name', 'ar'))->toBe('المعادي')
        ->and($area->getTranslation('name', 'en'))->toBe('Maadi')
        ->and($area->slug)->toBe('maadi')
        ->and($area->getAttributes()['slug'])->toBe('maadi');
});
