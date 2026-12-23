<?php

declare(strict_types=1);

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Filament\Resources\Pages\EditMaterial;
use Finishing\Catalog\Filament\Resources\Pages\EditService;
use Finishing\Catalog\Models\Material;
use Finishing\Catalog\Models\MaterialCategory;
use Finishing\Catalog\Models\Service;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    actingAs(User::factory()->role(StaffRole::SuperAdmin)->create());
});

function pricedMaterial(?int $piasters): Material
{
    $category = MaterialCategory::query()->create([
        'name' => ['ar' => 'سيراميك'],
        'slug' => 'ceramics',
    ]);

    return Material::query()->create([
        'material_category_id' => $category->id,
        'name' => ['ar' => 'سيراميك أرضيات'],
        'slug' => 'floor-ceramic',
        'quality_tier' => QualityTier::cases()[0],
        'unit' => PriceUnit::cases()[0],
        'price' => $piasters,
    ]);
}

// 150_000 is whole pounds; the others would show a lost or rounded fraction.
dataset('piasters', [150_000, 123_456, 29, 0]);

it('opens a priced service and saves it unchanged', function (int $piasters): void {
    $service = Service::factory()->create(['starting_price' => $piasters]);

    get("/admin/services/{$service->ulid}/edit")->assertSuccessful();

    // Saved twice: the second save starts from the state the first one left.
    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors()
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->fresh()?->starting_price?->piasters)->toBe($piasters);
})->with('piasters');

it('opens a priced material and saves it unchanged', function (int $piasters): void {
    $material = pricedMaterial($piasters);

    get("/admin/materials/{$material->ulid}/edit")->assertSuccessful();

    Livewire::test(EditMaterial::class, ['record' => $material->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors()
        ->call('save')
        ->assertHasNoFormErrors();

    expect($material->fresh()?->price?->piasters)->toBe($piasters);
})->with('piasters');

it('keeps an empty price empty', function (): void {
    $service = Service::factory()->create(['starting_price' => null]);
    $material = pricedMaterial(null);

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditMaterial::class, ['record' => $material->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->refresh()->starting_price)->toBeNull()
        ->and($material->refresh()->price)->toBeNull();
});

it('stores an edited price in piasters and clears a removed one', function (): void {
    $service = Service::factory()->create(['starting_price' => 150_000]);
    $material = pricedMaterial(150_000);

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm(['starting_price' => '1750.50'])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditMaterial::class, ['record' => $material->getRouteKey()])
        ->fillForm(['price' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->refresh()->starting_price?->piasters)->toBe(175_050)
        ->and($material->refresh()->price)->toBeNull();
});
