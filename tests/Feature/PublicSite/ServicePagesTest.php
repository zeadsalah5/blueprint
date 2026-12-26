<?php

declare(strict_types=1);

use Finishing\Catalog\Filament\Resources\Pages\ListAreas;
use Finishing\Catalog\Filament\Resources\Pages\ListServices;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Catalog\Models\ServiceFeature;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function publishedService(array $attributes = []): Service
{
    $category = ServiceCategory::factory()->published()->create([
        'name' => ['ar' => 'تشطيبات متكاملة', 'en' => 'Full Finishing'],
    ]);

    return Service::factory()->published()->create(array_merge([
        'service_category_id' => $category->id,
        'slug' => 'apartment-finishing',
        'name' => ['ar' => 'تشطيب شقق كامل', 'en' => 'Apartment Finishing'],
        'summary' => ['ar' => 'ملخص الخدمة', 'en' => 'Service summary'],
    ], $attributes));
}

it('renders the services index in both locales with one H1', function (string $path): void {
    publishedService();

    $response = $this->get($path);

    $response->assertOk();

    expect(substr_count($response->getContent(), '<h1'))->toBe(1);
})->with(['/services', '/en/services']);

it('drops a category that has no published service', function (): void {
    ServiceCategory::factory()->published()->create([
        'name' => ['ar' => 'مجموعة فارغة', 'en' => 'Empty group'],
    ]);

    // No heading without content (docs/design/README.md).
    $this->get('/services')->assertOk()->assertDontSee('مجموعة فارغة', false);
});

it('renders a service page in both locales', function (): void {
    publishedService();

    $this->get('/services/apartment-finishing')->assertOk()->assertSee('تشطيب شقق كامل', false);
    $this->get('/en/services/apartment-finishing')->assertOk()->assertSee('Apartment Finishing', false);
});

it('renders only the bands the editor filled in', function (): void {
    $service = publishedService(['body' => [
        ['type' => 'overview', 'data' => [
            'heading' => ['ar' => 'نظرة عامة', 'en' => 'Overview'],
            'content' => ['ar' => '<p>فقرة.</p>', 'en' => '<p>Paragraph.</p>'],
        ]],
    ]]);

    $response = $this->get("/services/{$service->slug}");

    $response->assertOk()
        ->assertSee('id="overview"', false)
        // Nothing was written for these, so their anchors must not exist —
        // otherwise the sub-navigation would link to an empty section.
        ->assertDontSee('id="stages"', false)
        ->assertDontSee('id="materials"', false)
        ->assertDontSee('id="included"', false);
});

it('builds the included grid from the service features', function (): void {
    $service = publishedService();

    ServiceFeature::query()->create([
        'service_id' => $service->id,
        'title' => ['ar' => 'أعمال الكهرباء', 'en' => 'Electrical works'],
        'description' => ['ar' => 'تمديدات كاملة', 'en' => 'Full installation'],
        'icon' => 'zap',
        'sort' => 0,
    ]);

    $this->get("/services/{$service->slug}")
        ->assertOk()
        ->assertSee('id="included"', false)
        ->assertSee('أعمال الكهرباء', false);
});

it('shows a starting price only when the company set one', function (): void {
    $without = publishedService();

    $this->get("/services/{$without->slug}")
        ->assertOk()
        ->assertDontSee(__('serviceDetail.factPrice'), false);

    $without->starting_price = 150000;
    $without->save();

    $this->get("/services/{$without->slug}")
        ->assertOk()
        ->assertSee(__('serviceDetail.factPrice'), false)
        ->assertSee('1,500', false);
});

it('strips editor markup out of the overview rather than echoing it', function (): void {
    $service = publishedService(['body' => [
        ['type' => 'overview', 'data' => [
            'content' => ['ar' => '<p>نص <script>alert(1)</script>آمن</p>', 'en' => '<p>Safe</p>'],
        ]],
    ]]);

    $this->get("/services/{$service->slug}")
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('shows the summary alone, and no list of other services, until the page has content', function (): void {
    $service = publishedService();
    Service::factory()->published()->create([
        'service_category_id' => $service->service_category_id,
        'name' => ['ar' => 'خدمة مجاورة', 'en' => 'Sibling'],
    ]);

    $this->get('/services/apartment-finishing')->assertOk()
        ->assertSee('ملخص الخدمة')
        ->assertDontSee('id="overview"', false)
        ->assertDontSee('id="related"', false);

    $service->update(['body' => [['type' => 'checklist', 'data' => ['items' => [
        ['text' => ['ar' => 'ملف تسليم', 'en' => 'A handover file']],
    ]]]]]);

    // A checklist with no overview text still has its section.
    $this->get('/services/apartment-finishing')->assertOk()
        ->assertSee('id="overview"', false)->assertSee('ملف تسليم')
        ->assertSee('id="related"', false);
});

it('draws the brand frame where a photo is missing and never says so to a visitor', function (string $path): void {
    publishedService();
    Area::factory()->active()->create(['slug' => 'cairo']);

    $this->get($path)->assertOk()
        ->assertSee('ph-brand is-forest', false)
        ->assertDontSee('صورة مؤقتة')->assertDontSee('Placeholder image');
})->with(['/', '/en', '/services', '/services/apartment-finishing', '/areas/cairo', '/en/areas/cairo']);

it('marks a missing photo in the admin tables', function (): void {
    Role::findOrCreate(StaffRole::Admin->value, 'web');
    $this->actingAs(User::factory()->role(StaffRole::Admin)->create());
    $service = publishedService();
    $area = Area::factory()->active()->create();

    Livewire::test(ListServices::class)->assertTableColumnStateSet('photo', 'صورة مؤقتة', $service);
    Livewire::test(ListAreas::class)->assertTableColumnStateSet('photo', 'صورة مؤقتة', $area);

    Storage::fake('public');
    $service->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection(Service::MEDIA_CARD);
    Livewire::test(ListServices::class)->assertTableColumnStateSet('photo', null, $service);
});
