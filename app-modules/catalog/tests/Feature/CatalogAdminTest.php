<?php

declare(strict_types=1);

use Finishing\Catalog\Filament\Resources\Pages\CreateService;
use Finishing\Catalog\Filament\Resources\Pages\EditService;
use Finishing\Catalog\Filament\Resources\Pages\ListServices;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Events\ContentPublished;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    actingAs(User::factory()->role(StaffRole::Admin)->create());
});

it('renders every catalog screen on the admin panel', function (string $path): void {
    get($path)->assertSuccessful();
})->with([
    '/admin/services',
    '/admin/service-categories',
    '/admin/areas',
    '/admin/finishing-levels',
    '/admin/materials',
    '/admin/material-categories',
    '/admin/brands',
    '/admin/company',
]);

it('creates a service in both languages through the admin form', function (): void {
    $category = ServiceCategory::factory()->create();

    Livewire::test(CreateService::class)
        ->fillForm([
            'service_category_id' => $category->id,
            'slug' => 'apartment-finishing',
            'name' => ['ar' => 'تشطيب شقق كامل', 'en' => 'Apartment Finishing'],
            'summary' => ['ar' => 'ملخّص عربي', 'en' => 'English summary'],
            'card_variant' => 'standard',
            'sort' => 0,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $service = Service::query()->where('slug', 'apartment-finishing')->firstOrFail();

    expect($service->getTranslation('name', 'ar'))->toBe('تشطيب شقق كامل')
        ->and($service->getTranslation('name', 'en'))->toBe('Apartment Finishing')
        ->and($service->getTranslation('summary', 'en'))->toBe('English summary')
        // The Action, not the form, decides this: a new service is a draft.
        ->and($service->status)->toBe(PublishStatus::Draft);
});

it('rejects a slug that is not latin lowercase with dashes', function (): void {
    $category = ServiceCategory::factory()->create();

    Livewire::test(CreateService::class)
        ->fillForm([
            'service_category_id' => $category->id,
            'slug' => 'تشطيب شقق',
            'name' => ['ar' => 'تشطيب شقق كامل'],
            'card_variant' => 'standard',
            'sort' => 0,
        ])
        ->call('create')
        ->assertHasFormErrors(['slug']);
});

it('publishes a service from the list and fires the event', function (): void {
    Event::fake([ContentPublished::class]);

    $service = Service::factory()->create();

    Livewire::test(ListServices::class)
        ->callTableAction('publish', $service);

    expect($service->fresh()?->status)->toBe(PublishStatus::Published);

    Event::assertDispatched(ContentPublished::class);
});

it('will not let the edit form publish a service behind the Action', function (): void {
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Published->value])
        ->call('save');

    // The select does not offer `published` at all, so the service stays a
    // draft: only PublishService stamps the date and fires the event.
    expect($service->fresh()?->status)->toBe(PublishStatus::Draft);
});

it('saves an edit to a published service and leaves it published', function (): void {
    $service = Service::factory()->published()->create();
    $publishedAt = $service->published_at;

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->assertFormFieldIsDisabled('status')
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertSee('الخدمة منشورة بالفعل')
        ->assertDontSee('النشر من زر «نشر»')
        ->fillForm(['summary' => ['ar' => 'ملخص جديد']])
        ->call('save')
        ->assertHasNoFormErrors();

    $saved = $service->refresh();

    expect($saved->getTranslation('summary', 'ar'))->toBe('ملخص جديد')
        ->and($saved->status)->toBe(PublishStatus::Published)
        ->and($saved->published_at?->toDateTimeString())->toBe($publishedAt?->toDateTimeString());
});

it('saves a Builder block from the admin form', function (): void {
    $category = ServiceCategory::factory()->create();

    Livewire::test(CreateService::class)
        ->fillForm([
            'service_category_id' => $category->id,
            'slug' => 'villa-finishing',
            'name' => ['ar' => 'تشطيب فيلات'],
            'card_variant' => 'standard',
            'sort' => 0,
            'body' => [
                [
                    'type' => 'overview',
                    'data' => [
                        'heading' => ['ar' => 'نظرة عامة', 'en' => 'Overview'],
                        'content' => ['ar' => '<p>نص عربي</p>', 'en' => '<p>English</p>'],
                    ],
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $service = Service::query()->where('slug', 'villa-finishing')->firstOrFail();

    expect($service->body)->toHaveCount(1)
        ->and($service->body[0]['type'] ?? null)->toBe('overview');
});
