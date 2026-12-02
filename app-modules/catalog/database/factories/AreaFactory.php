<?php

declare(strict_types=1);

namespace Finishing\Catalog\Database\Factories;

use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Area>
 */
final class AreaFactory extends Factory
{
    protected $model = Area::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = Str::slug($this->faker->unique()->slug(2, false));

        return [
            'parent_id' => null,
            'name' => ['ar' => 'منطقة '.$slug, 'en' => Str::headline($slug)],
            'slug' => $slug,
            'level' => AreaLevel::Governorate,
            // Inactive by default, exactly like the seeder (ADR 29): a test
            // that forgets to activate must not accidentally pass the public
            // scope.
            'is_active' => false,
            'sort' => 0,
        ];
    }

    public function active(): self
    {
        return $this->state(fn (): array => ['is_active' => true]);
    }

    public function ofLevel(AreaLevel $level): self
    {
        return $this->state(fn (): array => ['level' => $level]);
    }

    public function childOf(Area $parent): self
    {
        return $this->state(fn (): array => [
            'parent_id' => $parent->id,
            'level' => $parent->level->childLevel() ?? AreaLevel::District,
        ]);
    }
}
