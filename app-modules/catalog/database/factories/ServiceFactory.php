<?php

declare(strict_types=1);

namespace Finishing\Catalog\Database\Factories;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
final class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = Str::slug($this->faker->unique()->slug(3, false));

        return [
            'service_category_id' => ServiceCategory::factory(),
            'name' => ['ar' => 'خدمة '.$slug, 'en' => Str::headline($slug)],
            'slug' => $slug,
            'starting_price' => null,
            'price_unit' => PriceUnit::SquareMetre,
            'card_variant' => 'standard',
            'is_featured' => false,
            'status' => PublishStatus::Draft,
            'sort' => 0,
            'published_at' => null,
        ];
    }

    public function published(): self
    {
        return $this->state(fn (): array => [
            'status' => PublishStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Integer piasters, never a float: Money refuses one with a TypeError.
     */
    public function pricedAt(int $piasters): self
    {
        return $this->state(fn (): array => ['starting_price' => $piasters]);
    }
}
