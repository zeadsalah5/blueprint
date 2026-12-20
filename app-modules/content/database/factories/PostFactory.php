<?php

declare(strict_types=1);

namespace Finishing\Content\Database\Factories;

use Finishing\Content\Models\Author;
use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_category_id' => PostCategory::factory(),
            'author_id' => Author::factory(),
            'title' => ['ar' => 'مقال تجريبي', 'en' => 'A sample article'],
            'excerpt' => ['ar' => 'مقتطف تجريبي.', 'en' => 'A sample excerpt.'],
            'body' => [
                ['type' => 'lead', 'data' => ['text' => ['ar' => 'فقرة افتتاحية تجريبية.', 'en' => 'A sample lead paragraph.']]],
                ['type' => 'h2', 'data' => ['text' => ['ar' => 'عنوان فرعي', 'en' => 'A subheading']]],
                ['type' => 'p', 'data' => ['text' => ['ar' => 'فقرة تجريبية.', 'en' => 'A sample paragraph.']]],
            ],
            'slug' => $this->faker->unique()->slug(3, false),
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
}
