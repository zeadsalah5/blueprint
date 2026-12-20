<?php

declare(strict_types=1);

namespace Finishing\Content\Database\Factories;

use Finishing\Content\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Author>
 */
class AuthorFactory extends Factory
{
    protected $model = Author::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => 'كاتب تجريبي', 'en' => 'A sample author'],
            'role' => ['ar' => 'مهندس تنفيذ', 'en' => 'Site engineer'],
            'bio' => ['ar' => 'نبذة تجريبية.', 'en' => 'A sample biography.'],
            'credentials' => [['text_ar' => 'خبرة تجريبية', 'text_en' => 'Sample credential']],
            'slug' => $this->faker->unique()->slug(2, false),
            'is_active' => true,
        ];
    }
}
