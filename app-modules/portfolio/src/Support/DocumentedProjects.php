<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Support;

use Finishing\Core\Contracts\LocalProjectCount;
use Finishing\Portfolio\Models\ShowcaseProject;

/**
 * The real answer to "has the company worked here", replacing the null
 * implementation `core` has been binding since phase 04.
 *
 * This class is what finally lets a service x area landing page publish. The
 * check itself has not changed and is not relaxed: blueprint section 5 says
 * a page targeting "تشطيب شقق بالتجمع الخامس" needs at least one documented
 * project there, and until this module existed there was nowhere to document
 * one, so the honest answer was zero.
 *
 * The count is of published projects only. A draft case study is work the
 * public cannot see, so it proves nothing to a visitor who follows the
 * landing page expecting evidence.
 */
final class DocumentedProjects implements LocalProjectCount
{
    public function forAreaAndService(int $areaId, ?int $serviceId = null): int
    {
        $query = ShowcaseProject::query()
            ->published()
            ->where('area_id', $areaId);

        if ($serviceId !== null) {
            // The headline service or any of the services carried out: a
            // villa finished end to end is proof for its electrical work too.
            $query->where(static function ($inner) use ($serviceId): void {
                $inner->where('service_id', $serviceId)
                    ->orWhereHas('services', static fn ($pivot) => $pivot->whereKey($serviceId));
            });
        }

        return $query->count();
    }

    public function isAvailable(): bool
    {
        return true;
    }
}
