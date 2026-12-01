<?php

declare(strict_types=1);

namespace Finishing\Identity\Database\Factories;

use Finishing\Identity\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Customer>
 */
final class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $phone = '01'.$this->faker->randomElement(['0', '1', '2', '5']).$this->faker->unique()->numerify('########');

        return [
            'name' => $this->faker->name(),
            'phone' => $phone,
            'whatsapp' => $phone,
            'email' => $this->faker->unique()->safeEmail(),
            'password' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): self
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
