<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

/**
 * How many documented projects the company has in one area.
 *
 * The service x area landing page may not be published without at least one
 * (docs/blueprint.md section 5): a page targeting "تشطيب شقق بالتجمع الخامس"
 * with no work to show there is the doorway page the rule exists to prevent.
 *
 * It is a contract because the projects live in `portfolio`, which does not
 * exist until phase 05, and `seo` may not import another module's models
 * anyway. Until then `core` binds `NoLocalProjects`, which answers 0 — so the
 * check is real from the day it ships and simply cannot pass yet.
 */
interface LocalProjectCount
{
    /**
     * Published projects documented in this area, for this service.
     *
     * A service of null means "any project in the area".
     */
    public function forAreaAndService(int $areaId, ?int $serviceId = null): int;

    /**
     * Whether the counter is backed by a real projects table yet. The admin
     * shows a different message when it is not, so an editor is told the
     * module is missing rather than that their page is thin.
     */
    public function isAvailable(): bool;
}
