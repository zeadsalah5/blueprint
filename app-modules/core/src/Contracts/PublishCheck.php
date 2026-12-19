<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

use Finishing\Core\Data\LandingContext;
use Finishing\Core\Data\PublishCheckResult;

/**
 * One condition a service x area landing page must meet before it may be
 * published.
 *
 * The rule from docs/blueprint.md section 5 is that these pages are the
 * platform's main organic surface and its biggest risk: a hundred of them
 * generated from a template is a doorway-page penalty. Each check is its own
 * class so the list is readable, testable one at a time, and extendable by a
 * module that does not exist yet.
 */
interface PublishCheck
{
    /** Stable key for the admin and for tests. */
    public function key(): string;

    public function run(LandingContext $context): PublishCheckResult;
}
