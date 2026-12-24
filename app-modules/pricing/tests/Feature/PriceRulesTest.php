<?php

declare(strict_types=1);

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Pricing\Actions\SetPrice;
use Finishing\Pricing\Data\PriceData;
use Finishing\Pricing\Events\PriceChanged;
use Finishing\Pricing\Filament\Resources\Pages\CreateEstimateTemplate;
use Finishing\Pricing\Filament\Resources\Pages\ListPriceRules;
use Finishing\Pricing\Models\EstimateTemplate;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Support\PriceBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

function setPrice(Service $service, ?int $min, ?int $max, ?string $from = null, ?FinishingLevel $level = null): PriceRule
{
    return app(SetPrice::class)->handle(new PriceData(
        serviceId: $service->id,
        finishingLevelId: $level?->id,
        unit: PriceUnit::SquareMetre,
        minPrice: $min,
        maxPrice: $max,
        effectiveFrom: $from ?? PriceBook::today(),
    ));
}

function pricedLevel(): FinishingLevel
{
    return FinishingLevel::query()->create([
        'key' => QualityTier::Economy, 'slug' => 'economy', 'name' => ['ar' => 'اقتصادي', 'en' => 'Economy'],
    ]);
}

function priceStaff(StaffRole $role): User
{
    foreach (StaffRole::cases() as $case) {
        Role::findOrCreate($case->value, 'web');
    }

    return User::factory()->role($role)->create();
}

it('keeps the old price when a new one is set', function (): void {
    $service = Service::factory()->create();
    $old = setPrice($service, 100_00, 200_00);
    $new = setPrice($service, 150_00, 250_00);

    expect(PriceRule::query()->count())->toBe(2)
        ->and($old->refresh()->min_price?->piasters)->toBe(100_00)
        ->and(app(PriceBook::class)->current()->sole()->id)->toBe($new->id);
});

it('starts a scheduled price at midnight in cairo', function (): void {
    travelTo('2026-12-24 12:00:00');
    $service = Service::factory()->create();
    setPrice($service, 100_00, 200_00);
    setPrice($service, 300_00, 400_00, '2027-01-01');

    expect(app(PriceBook::class)->current()->sole()->min_price?->piasters)->toBe(100_00);

    // 22:30 UTC on the 31st is already the first in Cairo.
    travelTo('2026-12-31 22:30:00');

    expect(app(PriceBook::class)->current()->sole()->min_price?->piasters)->toBe(300_00);
});

it('withdraws a price without losing it', function (): void {
    $service = Service::factory()->create();
    setPrice($service, 100_00, 200_00);
    setPrice($service, null, null);

    expect(app(PriceBook::class)->current())->toBeEmpty()
        ->and(PriceRule::query()->count())->toBe(2);
});

it('refuses an impossible price', function (?int $min, ?int $max, string $from): void {
    expect(fn () => setPrice(Service::factory()->create(), $min, $max, $from))->toThrow(InvalidArgumentException::class);
    expect(PriceRule::query()->count())->toBe(0);
})->with([
    'one end only' => [100_00, null, '2999-01-01'],
    'upside down' => [200_00, 100_00, '2999-01-01'],
    'free' => [0, 100_00, '2999-01-01'],
    'in the past' => [100_00, 200_00, '2020-01-01'],
]);

it('cannot be edited or deleted, even in code', function (): void {
    $rule = setPrice(Service::factory()->create(), 100_00, 200_00);

    expect(fn () => $rule->update(['note' => 'x']))->toThrow(LogicException::class);
    expect(fn () => $rule->delete())->toThrow(LogicException::class);
});

it('prefers the price of the level over the one for every level', function (): void {
    $service = Service::factory()->create();
    $level = pricedLevel();
    $general = setPrice($service, 100_00, 200_00);
    $book = app(PriceBook::class)->current();

    expect(PriceBook::find($book, $service->id, $level->id, PriceUnit::SquareMetre)?->id)->toBe($general->id);

    $own = setPrice($service, 300_00, 400_00, level: $level);
    $book = app(PriceBook::class)->current();

    expect(PriceBook::find($book, $service->id, $level->id, PriceUnit::SquareMetre)?->id)->toBe($own->id)
        ->and(PriceBook::find($book, $service->id, $level->id, PriceUnit::Room))->toBeNull();
});

it('records what the price was and what it became', function (): void {
    Event::fake([PriceChanged::class]);
    $service = Service::factory()->create();
    setPrice($service, 100_00, 200_00);
    setPrice($service, 150_00, 250_00);

    Event::assertDispatched(PriceChanged::class, static fn (PriceChanged $e): bool => $e->oldMin === 100_00 && $e->newMin === 150_00);
    expect(Activity::query()->where('event', 'pricing.price_changed')->count())->toBe(2);
});

it('sets and changes a price from the panel', function (): void {
    actingAs($user = priceStaff(StaffRole::SalesManager));
    $service = Service::factory()->create();

    Livewire::test(ListPriceRules::class)
        ->callAction('setPrice', [
            'service_id' => $service->id, 'finishing_level_id' => null, 'unit' => PriceUnit::SquareMetre->value,
            'min_price' => '1250.50', 'max_price' => '1800', 'effective_from' => PriceBook::today(),
        ])
        ->assertHasNoFormErrors();

    $rule = PriceRule::query()->sole();
    expect($rule->min_price?->piasters)->toBe(125_050)->and($rule->created_by)->toBe($user->id);

    Livewire::test(ListPriceRules::class)
        ->callTableAction('change', $rule, ['min_price' => '2000', 'max_price' => '1000', 'effective_from' => PriceBook::today()]);
    expect(PriceRule::query()->count())->toBe(1);

    Livewire::test(ListPriceRules::class)
        ->callTableAction('change', $rule, ['min_price' => '1300', 'max_price' => '1900', 'effective_from' => PriceBook::today()]);

    $current = app(PriceBook::class)->current()->sole();
    expect($current->min_price?->piasters)->toBe(1_300_00);

    // The old price leaves the default view but not the table.
    Livewire::test(ListPriceRules::class)
        ->assertCanSeeTableRecords([$current])
        ->assertCanNotSeeTableRecords([$rule])
        ->filterTable('current', null)
        ->assertCanSeeTableRecords([$current, $rule]);
});

it('lets only managers near prices', function (StaffRole $role, bool $allowed): void {
    $user = priceStaff($role);

    expect($user->can('viewAny', PriceRule::class))->toBe($allowed)
        ->and($user->can('create', PriceRule::class))->toBe($allowed)
        ->and($user->can('update', new EstimateTemplate))->toBe($allowed);
})->with([
    [StaffRole::Admin, true], [StaffRole::SalesManager, true],
    [StaffRole::SalesAgent, false], [StaffRole::ContentEditor, false], [StaffRole::Finance, false],
]);

it('builds a template and works out its quantities exactly', function (): void {
    actingAs(priceStaff(StaffRole::Admin));
    $service = Service::factory()->create();

    Livewire::test(CreateEstimateTemplate::class)
        ->fillForm(['property_type' => PropertyType::Clinic->value, 'items' => [[
            'service_id' => $service->id, 'unit' => PriceUnit::Point->value, 'is_optional' => false,
            'qty_fixed' => 2, 'qty_per_sqm' => 0.1, 'qty_per_room' => 6, 'qty_per_bathroom' => 3,
        ]]])
        ->call('create')
        ->assertHasNoFormErrors();

    $item = EstimateTemplate::query()->sole()->items()->sole();

    // 2 + 0.1 x 123 + 6 x 3 + 3 x 2 = 38.3
    expect($item->quantityMilli(123, 3, 2))->toBe(38_300);
});
