<?php

declare(strict_types=1);

namespace Finishing\Analytics\Database\Factories;

use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Visit> */
class VisitFactory extends Factory
{
    protected $model = Visit::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ip' => fake()->ipv4(),
            'path' => '/services',
            'source' => VisitSource::Direct,
            'is_bot' => false,
            'agent' => 'Firefox',
            'device' => 'desktop',
        ];
    }

    public function bot(string $name = 'Googlebot'): self
    {
        return $this->state(['is_bot' => true, 'agent' => $name, 'device' => null]);
    }
}
