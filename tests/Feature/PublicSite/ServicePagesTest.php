<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Catalog\Models\ServiceFeature;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
