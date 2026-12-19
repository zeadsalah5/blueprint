<?php

declare(strict_types=1);

namespace Finishing\Catalog\Publishing;

use Finishing\Catalog\Models\LandingPage;
use Finishing\Core\Contracts\PublishCheck;
use Finishing\Core\Data\LandingContext;
use Finishing\Core\Data\PublishCheckResult;

/**
 * The page has at least 300 words of its own prose.
 *
 * The number is from docs/blueprint.md section 5. It is not a quality
 * measure — plenty of bad pages clear 300 words — but it is the cheapest
 * honest signal that someone wrote about this place rather than filled a
 * template, and it is the one an editor can see themselves failing.
 */
final class HasEnoughWords implements PublishCheck
{
    public function key(): string
    {
        return 'words';
    }

    public function run(LandingContext $context): PublishCheckResult
    {
        $passed = $context->wordCount >= LandingPage::MINIMUM_WORDS;

        return new PublishCheckResult(
            key: $this->key(),
            passed: $passed,
            message: $passed
                ? (string) __('seo.check.wordsPassed')
                : (string) __('seo.check.wordsFailed', ['minimum' => LandingPage::MINIMUM_WORDS]),
            measured: (string) __('seo.check.wordsMeasured', [
                'count' => $context->wordCount,
                'minimum' => LandingPage::MINIMUM_WORDS,
            ]),
        );
    }
}
