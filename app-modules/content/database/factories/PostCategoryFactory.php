<?php

declare(strict_types=1);

namespace Finishing\Content\Database\Factories;

use Finishing\Content\Models\PostCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostCategory>
 */
class PostCategoryFactory extends Factory
{
    protected $model = PostCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = $this->faker->unique()->slug(2, false);

        return [
            'name' => ['ar' => 'تصنيف تجريبي', 'en' => 'A sample category'],
            'description' => ['ar' => 'وصف تجريبي للتصنيف.', 'en' => 'A sample category description.'],
            'slug' => $slug,
            'icon' => 'chart',
            'is_active' => true,
            'sort' => 0,
        ];
    }

    public function inactive(): self
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
