<?php

declare(strict_types=1);

namespace Finishing\Crm\Database\Factories;

use Finishing\Crm\Models\EngineerSlot;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EngineerSlot>
 */
class EngineerSlotFactory extends Factory
{
    protected $model = EngineerSlot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $starts = now()->addDays(2)->setTime(10, 0);

        return [
            'user_id' => User::factory(),
            'starts_at' => $starts,
            'ends_at' => $starts->copy()->addHours(2),
            'area_id' => null,
            'lead_id' => null,
        ];
    }

    /** A slot already in the past, which nothing may book. */
    public function past(): self
    {
        $starts = now()->subWeek()->setTime(10, 0);

        return $this->state(fn (): array => [
            'starts_at' => $starts,
            'ends_at' => $starts->copy()->addHours(2),
        ]);
    }

    public function forArea(int $areaId): self
    {
        return $this->state(fn (): array => ['area_id' => $areaId]);
    }

    public function bookedBy(int $leadId): self
    {
        return $this->state(fn (): array => [
            'lead_id' => $leadId,
            'booked_at' => now(),
        ]);
    }
}
