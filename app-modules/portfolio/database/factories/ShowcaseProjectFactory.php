<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Database\Factories;

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Portfolio\Enums\PropertyType;
use Finishing\Portfolio\Models\ShowcaseProject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShowcaseProject>
 */
class ShowcaseProjectFactory extends Factory
{
    protected $model = ShowcaseProject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'area_id' => Area::factory(),
            'service_id' => Service::factory(),
            'title' => ['ar' => 'مشروع تجريبي', 'en' => 'A sample project'],
            'summary' => ['ar' => 'ملخص تجريبي للمشروع.', 'en' => 'A sample project summary.'],
            'body' => [],
            'slug' => $this->faker->unique()->slug(3, false),
            'property_type' => PropertyType::Apartment,
            'area_sqm' => 140,
            'duration_weeks' => 10,
            'completed_year' => 2026,
            'status' => PublishStatus::Draft,
            'published_at' => null,
            'is_featured' => false,
        ];
    }

    public function published(): self
    {
        return $this->state(fn (): array => [
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function featured(): self
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }

    public function in(Area $area): self
    {
        return $this->state(fn (): array => ['area_id' => $area->id]);
    }

    public function of(Service $service): self
    {
        return $this->state(fn (): array => ['service_id' => $service->id]);
    }
}
