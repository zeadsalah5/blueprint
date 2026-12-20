<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Database\Factories;

use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Portfolio\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    protected $model = Testimonial::class;

    /**
     * Unpublishable by default. A test that wants a visible testimonial has
     * to say so, which is the right way round for a flag that exists to keep
     * unapproved praise off the site.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'projects_showcase_id' => ShowcaseProject::factory(),
            'display_name' => 'عميل تجريبي',
            'body' => ['ar' => 'رأي تجريبي.', 'en' => 'A sample testimonial.'],
            'rating' => 5,
            'is_approved' => false,
            'has_consent' => false,
            'sort' => 0,
        ];
    }

    public function publishable(): self
    {
        return $this->state(fn (): array => [
            'is_approved' => true,
            'has_consent' => true,
        ]);
    }
}
