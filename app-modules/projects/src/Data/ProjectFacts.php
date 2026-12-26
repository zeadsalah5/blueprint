<?php

declare(strict_types=1);

namespace Finishing\Projects\Data;

use Carbon\CarbonImmutable;
use Finishing\Catalog\Enums\PropertyType;

/** What another module may know about a project. */
final readonly class ProjectFacts
{
    public function __construct(
        public int $id,
        public string $ulid,
        public string $reference,
        public string $contractReference,
        public int $customerId,
        public string $customerName,
        public ?string $customerEmail,
        public ?string $place,
        public ?PropertyType $propertyType,
        public ?int $managerId,
        public ?int $supervisorId,
        /** The day in Cairo. Null while work is under way, and again if the project is reopened. */
        public ?CarbonImmutable $handedOverOn,
    ) {}
}
