<?php

declare(strict_types=1);

namespace Finishing\Catalog\Database\Factories;

use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ServiceCategory>
 */
final class ServiceCategoryFactory extends Factory
{
    protected $model = ServiceCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = Str::slug($this->faker->unique()->slug(3, false));

        return [
            // Both locales always, so a test that switches locale still has
            // something to read (ADR 26: one shared Latin slug, two names).
            'name' => ['ar' => 'قسم '.$slug, 'en' => Str::headline($slug)],
            'slug' => $slug,
            'icon' => 'layers',
            'status' => PublishStatus::Draft,
            'sort' => 0,
        ];
    }

    public function published(): self
    {
        return $this->state(fn (): array => ['status' => PublishStatus::Published]);
    }
}
