<?php

declare(strict_types=1);

use Finishing\Catalog\Actions\CreateService;
use Finishing\Catalog\Actions\PublishService;
use Finishing\Catalog\Actions\UpdateService;
use Finishing\Catalog\Data\ServiceData;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Events\ContentPublished;
use Finishing\Core\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 */
function serviceData(ServiceCategory $category, array $overrides = []): ServiceData
{
    return new ServiceData(...array_merge([
        'serviceCategoryId' => $category->id,
        'name' => ['ar' => 'تشطيب شقق كامل', 'en' => 'Apartment Finishing'],
        'slug' => 'apartment-finishing',
        'summary' => ['ar' => 'ملخّص', 'en' => 'Summary'],
        'body' => [
            ['type' => 'overview', 'data' => ['content' => ['ar' => 'نص', 'en' => 'Text']]],
        ],
        'priceUnit' => PriceUnit::SquareMetre,
    ], $overrides));
}

it('creates a service as a draft, never published', function (): void {
    $category = ServiceCategory::factory()->create();

    $service = app(CreateService::class)->handle(serviceData($category));

    expect($service->status)->toBe(PublishStatus::Draft)
        ->and($service->published_at)->toBeNull()
        ->and($service->ulid)->not->toBeEmpty()
        ->and($service->getTranslation('name', 'ar'))->toBe('تشطيب شقق كامل')
        ->and($service->getTranslation('name', 'en'))->toBe('Apartment Finishing')
        ->and($service->body)->toHaveCount(1);
});

it('dispatches ContentPublished when a service is published', function (): void {
    Event::fake([ContentPublished::class]);

    $service = Service::factory()->create(['slug' => 'villa-finishing']);

    app(PublishService::class)->handle($service);

    Event::assertDispatched(
        ContentPublished::class,
        static fn (ContentPublished $event): bool => $event->modelClass === Service::class
            && $event->modelId === $service->id
            && $event->type === 'service'
            && $event->slug === 'villa-finishing'
            && $event->ulid === $service->ulid
    );
});

it('marks the service published and stamps the date', function (): void {
    $service = Service::factory()->create();

    app(PublishService::class)->handle($service);

    expect($service->fresh()?->status)->toBe(PublishStatus::Published)
        ->and($service->fresh()?->published_at)->not->toBeNull()
        ->and($service->fresh()?->isPublished())->toBeTrue();
});

it('keeps the original published_at when a service is re-published', function (): void {
    $first = now()->subMonth()->startOfSecond();
    $service = Service::factory()->create([
        'status' => PublishStatus::Archived,
        'published_at' => $first,
    ]);

    app(PublishService::class)->handle($service);

    // datePublished in schema.org and the sitemap both read this, so an
    // archive-then-republish must not look like brand new content.
    expect($service->fresh()?->published_at?->toIso8601String())
        ->toBe($first->toIso8601String());
});

it('records the publish in the activity log', function (): void {
    $service = Service::factory()->create();

    app(PublishService::class)->handle($service);

    $activity = DB::table('activity_log')
        ->where('event', 'content.published')
        ->where('subject_id', $service->id)
        ->first();

    expect($activity)->not->toBeNull();
});

it('updates a service without taking it off the site', function (): void {
    $category = ServiceCategory::factory()->create();
    $service = Service::factory()->published()->create();

    app(UpdateService::class)->handle($service, serviceData($category, [
        'slug' => 'renamed-service',
        'name' => ['ar' => 'اسم جديد', 'en' => 'New Name'],
        'startingPrice' => 150_000,
    ]));

    $fresh = $service->fresh();

    expect($fresh?->status)->toBe(PublishStatus::Published)
        ->and($fresh?->slug)->toBe('renamed-service')
        ->and($fresh?->getTranslation('name', 'ar'))->toBe('اسم جديد')
        // 150,000 piasters is 1,500.00 EGP. Integers all the way down.
        ->and($fresh?->starting_price)->toBeInstanceOf(Money::class)
        ->and($fresh?->starting_price?->piasters)->toBe(150_000)
        ->and($fresh?->starting_price?->toDecimalString())->toBe('1500.00');
});

it('leaves starting_price null when no price is agreed', function (): void {
    $category = ServiceCategory::factory()->create();

    $service = app(CreateService::class)->handle(serviceData($category, ['startingPrice' => null]));

    // The brand rule: a missing price renders nothing, never a guess or a zero.
    expect($service->starting_price)->toBeNull()
        ->and($service->fresh()?->starting_price)->toBeNull();
});
