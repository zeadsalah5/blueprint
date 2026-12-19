<?php

declare(strict_types=1);

namespace Finishing\Catalog\Publishing;

use Finishing\Core\Contracts\LocalProjectCount;
use Finishing\Core\Contracts\PublishCheck;
use Finishing\Core\Data\LandingContext;
use Finishing\Core\Data\PublishCheckResult;

/**
 * The company has at least one documented project in this area.
 *
 * This is the check that means the page is not a doorway: whatever the prose
 * says, there is work here to point at. It reads the count through a contract
 * because the projects live in `portfolio`, which arrives in phase 05.
 *
 * Until then the bound implementation answers 0 and says so, so every landing
 * page stays a draft. That is the intended behaviour, not a gap: a page
 * claiming "تشطيب شقق في التجمع الخامس" with nothing built there is the thing
 * the rule forbids, and shipping the rule switched off would have been the
 * same as not shipping it.
 */
final class HasLocalProject implements PublishCheck
{
    public function __construct(
        private readonly LocalProjectCount $projects,
    ) {}

    public function key(): string
    {
        return 'local_project';
    }

    public function run(LandingContext $context): PublishCheckResult
    {
        if (! $this->projects->isAvailable()) {
            return new PublishCheckResult(
                key: $this->key(),
                passed: false,
                message: (string) __('seo.check.projectsUnavailable'),
                unavailable: true,
            );
        }

        $count = $this->projects->forAreaAndService($context->areaId, $context->serviceId);
        $passed = $count > 0;

        return new PublishCheckResult(
            key: $this->key(),
            passed: $passed,
            message: $passed
                ? (string) __('seo.check.projectsPassed')
                : (string) __('seo.check.projectsFailed'),
            measured: (string) __('seo.check.projectsMeasured', ['count' => $count]),
        );
    }
}
