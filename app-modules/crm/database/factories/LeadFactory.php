<?php

declare(strict_types=1);

namespace Finishing\Crm\Database\Factories;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // A real Egyptian mobile shape, because the validation rule is
            // `01[0125]xxxxxxxx` and a factory that produced anything else
            // would pass tests the real form would reject.
            'phone' => '010'.$this->faker->numerify('########'),
            'name' => 'عميل تجريبي',
            'email' => null,
            'whatsapp' => null,
            'reference' => 'L-'.$this->faker->unique()->numerify('26-#####'),
            'status' => LeadStatus::New,
            'source' => LeadSource::Quote,
            'property_type' => PropertyType::Apartment,
            'size_sqm' => 140,
            'locale' => 'ar',
            'consented_at' => now(),
            'consent_policy_version' => '2026-12-23',
        ];
    }

    /** As SubmitLead does: the first service is one of the services. */
    public function configure(): self
    {
        return $this->afterCreating(static function (Lead $lead): void {
            if ($lead->service_id !== null) {
                $lead->services()->syncWithoutDetaching([$lead->service_id]);
            }
        });
    }

    public function status(LeadStatus $status): self
    {
        return $this->state(fn (): array => ['status' => $status]);
    }

    public function source(LeadSource $source): self
    {
        return $this->state(fn (): array => ['source' => $source]);
    }

    /** A lead nobody agreed to be contacted on. */
    public function withoutConsent(): self
    {
        return $this->state(fn (): array => [
            'consented_at' => null,
            'consent_policy_version' => null,
        ]);
    }

    /**
     * Arrived from a campaign, with the attribution a real visit would carry.
     */
    public function fromCampaign(string $source = 'google', string $medium = 'cpc'): self
    {
        return $this->state(fn (): array => [
            'utm_source' => $source,
            'utm_medium' => $medium,
            'utm_campaign' => 'finishing-cairo',
            'gclid' => $this->faker->lexify('??????????'),
            'landing_url' => 'https://example.test/services/apartment-finishing',
            'referrer_url' => 'https://www.google.com/',
            'first_touch_source' => $source,
            'last_touch_source' => $source,
        ]);
    }

    public function assignedTo(int $userId): self
    {
        return $this->state(fn (): array => ['assigned_to' => $userId]);
    }

    /** Closed as lost, with the reason the panel insists on. */
    public function lost(string $reason = 'الميزانية أقل من نطاق التنفيذ'): self
    {
        return $this->state(fn (): array => [
            'status' => LeadStatus::Lost,
            'lost_reason' => $reason,
        ]);
    }
}
