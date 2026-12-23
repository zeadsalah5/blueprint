<?php

declare(strict_types=1);

namespace Finishing\Crm\Database\Factories;

use Finishing\Crm\Models\Lead;
use Finishing\Crm\Models\LeadNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeadNote>
 */
class LeadNoteFactory extends Factory
{
    protected $model = LeadNote::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'user_id' => null,
            'body' => 'اتصلت ولم يرد، سأعاود غدًا.',
        ];
    }
}
