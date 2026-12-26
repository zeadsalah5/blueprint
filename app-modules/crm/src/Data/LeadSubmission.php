<?php

declare(strict_types=1);

namespace Finishing\Crm\Data;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Rules\EgyptianMobile;
use Spatie\LaravelData\Data;

/**
 * What a person told us, on its way to becoming a lead.
 *
 * Every form that captures a lead — the wizard, the short CTA form, the
 * contact page, later the calculator — builds one of these and hands it to
 * `SubmitLead`. That is the whole reason it exists: four forms and one
 * pipeline, so consent, attribution, assignment and the reference cannot
 * drift apart between them.
 *
 * The phone arrives here already normalised by `EgyptianMobile::normalise()`,
 * so the same person typing `+20 101 234 5678` and `01012345678` is one
 * person and not two leads.
 */
class LeadSubmission extends Data
{
    public function __construct(
        public string $name,
        public string $phone,
        public LeadSource $source,
        public ?string $whatsapp = null,
        public ?string $email = null,
        public ?int $serviceId = null,
        public ?int $areaId = null,
        public ?string $areaNote = null,
        public ?PropertyType $propertyType = null,
        /** Their own words when none of the property tiles fit. */
        public ?string $propertyTypeNote = null,
        public ?string $preferredContact = null,
        public ?int $sizeSqm = null,
        public ?int $finishingLevelId = null,
        /** Piasters, the visitor's own figure. */
        public ?int $budgetMin = null,
        public ?int $budgetMax = null,
        public ?string $startWindow = null,
        public ?string $details = null,
        /** True only when the visitor actually ticked the box. */
        public bool $consented = false,
        /** @var array<int, LeadFileDraft> */
        public array $files = [],
        /** @var array<int, int> Every service asked for. `serviceId` is the first. */
        public array $serviceIds = [],
    ) {}

    /** @return list<int> */
    public function allServiceIds(): array
    {
        return array_values(array_unique(array_filter([$this->serviceId, ...$this->serviceIds])));
    }

    /**
     * The canonical phone, which is what gets stored and what a duplicate is
     * judged on.
     */
    public function canonicalPhone(): string
    {
        return EgyptianMobile::normalise($this->phone);
    }

    /**
     * The separate WhatsApp number, normalised, or null when the visitor did
     * not give one.
     */
    public function canonicalWhatsapp(): ?string
    {
        $value = trim((string) $this->whatsapp);

        if ($value === '') {
            return null;
        }

        $normalised = EgyptianMobile::normalise($value);

        // Giving the same number twice is not a second number.
        return $normalised === $this->canonicalPhone() ? null : $normalised;
    }

    /**
     * The columns on `leads` that come from the person rather than from us.
     *
     * @return array<string, mixed>
     */
    public function toColumns(): array
    {
        return [
            'name' => trim($this->name),
            'phone' => $this->canonicalPhone(),
            'whatsapp' => $this->canonicalWhatsapp(),
            'email' => $this->email === null || trim($this->email) === '' ? null : trim($this->email),
            'source' => $this->source,
            'service_id' => $this->serviceId,
            'area_id' => $this->areaId,
            'area_note' => $this->areaNote === null || trim($this->areaNote) === '' ? null : trim($this->areaNote),
            'property_type' => $this->propertyType,
            'property_type_note' => $this->propertyTypeNote === null || trim($this->propertyTypeNote) === ''
                ? null
                : trim($this->propertyTypeNote),
            'preferred_contact' => $this->preferredContact,
            'size_sqm' => $this->sizeSqm,
            'finishing_level_id' => $this->finishingLevelId,
            'budget_min' => $this->budgetMin,
            'budget_max' => $this->budgetMax,
            'start_window' => $this->startWindow,
            'details' => $this->details === null || trim($this->details) === '' ? null : trim($this->details),
        ];
    }
}
