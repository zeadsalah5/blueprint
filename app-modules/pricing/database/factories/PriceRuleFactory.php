<?php

declare(strict_types=1);

namespace Finishing\Pricing\Database\Factories;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\Service;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Support\PriceBook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * For tests only. No seeder uses it: an invented price must never reach a
 * page a customer can read.
 *
 * @extends Factory<PriceRule>
 */
class PriceRuleFactory extends Factory
{
    protected $model = PriceRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'finishing_level_id' => null,
            'unit' => PriceUnit::SquareMetre,
            'min_price' => 1_000_00,
            'max_price' => 1_500_00,
            'effective_from' => PriceBook::today(),
        ];
    }
}
