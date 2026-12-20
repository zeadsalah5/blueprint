<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Database\Factories;

use Finishing\Portfolio\Enums\ProjectStage;
use Finishing\Portfolio\Models\ShowcaseImage;
use Finishing\Portfolio\Models\ShowcaseProject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShowcaseImage>
 */
class ShowcaseImageFactory extends Factory
{
    protected $model = ShowcaseImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'projects_showcase_id' => ShowcaseProject::factory(),
            'stage' => ProjectStage::After,
            'alt' => ['ar' => 'صورة تجريبية', 'en' => 'A sample photo'],
            'caption' => ['ar' => 'تعليق تجريبي', 'en' => 'A sample caption'],
            'sort' => 0,
        ];
    }

    public function stage(ProjectStage $stage): self
    {
        return $this->state(fn (): array => ['stage' => $stage]);
    }
}
