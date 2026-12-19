<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

use Finishing\Core\Contracts\LocalProjectCount;

/**
 * The answer until the portfolio module exists: nothing is documented
 * anywhere, because there is nowhere to document it.
 *
 * Returning 0 rather than skipping the check is the point. A landing page
 * cannot publish without local proof, and pretending the requirement is met
 * while no projects table exists would put exactly the thin pages the rule
 * forbids into the sitemap. `isAvailable()` is what lets the admin say why.
 */
final class NoLocalProjects implements LocalProjectCount
{
    public function forAreaAndService(int $areaId, ?int $serviceId = null): int
    {
        return 0;
    }

    public function isAvailable(): bool
    {
        return false;
    }
}
