<?php

declare(strict_types=1);

namespace Finishing\Projects\Data;

use Carbon\CarbonInterface;
use Finishing\Catalog\Enums\PropertyType;

final readonly class StartProjectData
{
    public function __construct(
        public int $managerId,
        public int $supervisorId,
        public ?PropertyType $propertyType,
        public CarbonInterface $plannedStart,
        public CarbonInterface $plannedEnd,
        /** Null picks the template for the kind of unit. */
        public ?int $templateId = null,
    ) {}
}
