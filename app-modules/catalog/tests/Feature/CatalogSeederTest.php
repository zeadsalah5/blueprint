<?php

declare(strict_types=1);

use Finishing\Catalog\Database\Seeders\CatalogSeeder;
use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/**
 * Run through the console rather than the TestCase's `seed()` helper, so the
 * seeder is exercised exactly as `php artisan db:seed` runs it.
 */
function seedCatalog(): void
{
    Artisan::call('db:seed', [
        '--class' => CatalogSeeder::class,
        '--no-interaction' => true,
    ]);
}

beforeEach(function (): void {
    seedCatalog();
});

it('seeds 22 areas across three governorates, all inactive', function (): void {
    // ADR 29: 22 cities and districts, plus the 3 governorates that hold them.
    expect(Area::ofLevel(AreaLevel::Governorate)->count())->toBe(3)
        ->and(Area::query()->where('level', '!=', AreaLevel::Governorate->value)->count())->toBe(22)
        ->and(Area::count())->toBe(25)
        // The whole point of the default: the company activates only the
        // coverage it can really deliver.
        ->and(Area::query()->where('is_active', true)->count())->toBe(0)
        ->and(Area::active()->count())->toBe(0);
});

it('nests the new cities the way customers search, not administratively', function (): void {
    $cairo = Area::query()->where('slug', 'cairo')->firstOrFail();
    $newCairo = Area::query()->where('slug', 'new-cairo')->firstOrFail();

    // ADR 17: no "المدن الجديدة" node; the standalone new cities sit directly
    // under القاهرة, and the three inside New Cairo nest under it.
    expect(Area::query()->where('slug', 'new-cities')->exists())->toBeFalse()
        ->and($newCairo->children->pluck('slug')->sort()->values()->all())
        ->toBe(['fifth-settlement', 'madinaty', 'rehab'])
        ->and($cairo->children->pluck('slug')->all())->toContain('obour', 'new-capital', 'shorouk')
        ->and($newCairo->parent?->slug)->toBe('cairo');
});

it('puts the north coast under matrouh, not cairo', function (): void {
    $northCoast = Area::query()->where('slug', 'north-coast')->firstOrFail();

    // ADR 29: forcing it under القاهرة would have made the tree lie about
    // geography — it is three hours away in مطروح.
    expect($northCoast->parent?->slug)->toBe('matrouh')
        ->and($northCoast->parent?->level)->toBe(AreaLevel::Governorate);
});

it('keeps both locales and one shared slug on every seeded area', function (): void {
    foreach (Area::all() as $area) {
        expect($area->getTranslation('name', 'ar'))->not->toBeEmpty()
            ->and($area->getTranslation('name', 'en'))->not->toBeEmpty()
            ->and($area->slug)->toMatch('/^[a-z0-9]+(?:-[a-z0-9]+)*$/');
    }
});

it('seeds the four finishing levels with no price and nothing published', function (): void {
    expect(FinishingLevel::count())->toBe(4)
        // Ordered by `sort`, which the seeder writes from the QualityTier
        // case order: cheapest first, as the comparison table renders them.
        ->and(FinishingLevel::query()->orderBy('sort')->pluck('key')->map(static fn (QualityTier $t): string => $t->value)->all())
        ->toBe(['economy', 'standard', 'premium', 'super_lux'])
        // ADR 11 keeps rates in price_rules (phase 07); there is no column here.
        ->and(Schema::hasColumn('finishing_levels', 'price'))->toBeFalse()
        // A level with no description must not render.
        ->and(FinishingLevel::active()->count())->toBe(0);
});

it('seeds five service categories with their services, all as drafts', function (): void {
    expect(ServiceCategory::count())->toBe(5)
        ->and(Service::count())->toBe(15)
        ->and(Service::query()->where('status', PublishStatus::Published)->count())->toBe(0)
        ->and(Service::query()->whereNotNull('published_at')->count())->toBe(0)
        ->and(ServiceCategory::published()->count())->toBe(0);
});

it('seeds no prices, summaries or images on the draft services', function (): void {
    // The owner approved the list as a starting point, not as content. A
    // seeded summary or price would be a claim the company has not made.
    foreach (Service::all() as $service) {
        expect($service->starting_price)->toBeNull();
        expect($service->getTranslations('summary'))->toBe([]);
        expect($service->body)->toBeNull();
        expect($service->getMedia(Service::MEDIA_HERO))->toHaveCount(0);
    }
});

it('is idempotent and never switches activated coverage back off', function (): void {
    $maadi = Area::query()->where('slug', 'maadi')->firstOrFail();
    $maadi->is_active = true;
    $maadi->save();

    seedCatalog();

    expect(Area::count())->toBe(25)
        ->and(Service::count())->toBe(15)
        ->and(ServiceCategory::count())->toBe(5)
        ->and(FinishingLevel::count())->toBe(4)
        ->and($maadi->fresh()?->is_active)->toBeTrue();
});
