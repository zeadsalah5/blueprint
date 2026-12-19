<?php

declare(strict_types=1);

namespace Finishing\Catalog\Publishing;

use Finishing\Catalog\Models\LandingPage;
use Finishing\Core\Contracts\PublishCheck;
use Finishing\Core\Data\LandingContext;
use Finishing\Core\Data\PublishCheckResult;

/**
 * The page is less than 60% similar to every other published landing page.
 *
 * Measured with Jaccard overlap over 3-word shingles (`Shingles`), which is
 * the standard cheap near-duplicate test and, unlike comparing whole strings,
 * notices a page that swapped the area name and nothing else — which is
 * exactly the failure mode this rule exists to catch.
 *
 * It compares against published pages only. A draft is someone's work in
 * progress and should not block the page they are drafting it from.
 *
 * The overlap itself is measured by `AssessLandingPage`, which needs the
 * number anyway to store on the row — this class only decides what the
 * number means.
 */
final class IsDistinctEnough implements PublishCheck
{
    public function key(): string
    {
        return 'similarity';
    }

    public function run(LandingContext $context): PublishCheckResult
    {
        $highest = $context->similarityPercent;
        $passed = $highest < LandingPage::MAXIMUM_SIMILARITY;

        return new PublishCheckResult(
            key: $this->key(),
            passed: $passed,
            message: $passed
                ? (string) __('seo.check.similarityPassed')
                : (string) __('seo.check.similarityFailed', ['maximum' => LandingPage::MAXIMUM_SIMILARITY]),
            measured: (string) __('seo.check.similarityMeasured', [
                'percent' => $highest,
                'maximum' => LandingPage::MAXIMUM_SIMILARITY,
            ]),
        );
    }
}
