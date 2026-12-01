<?php

declare(strict_types=1);

namespace Finishing\Identity\Database\Factories;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => '010'.$this->faker->numerify('########'),
            'email_verified_at' => now(),
            'password' => Hash::make(Str::random(32)),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): self
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /**
     * Assign a role after creation, so tests read as the sentence they assert:
     * User::factory()->role(StaffRole::SalesAgent)->create().
     */
    public function role(StaffRole $role): self
    {
        return $this->afterCreating(function (User $user) use ($role): void {
            $user->assignRole($role->value);
        });
    }
}
