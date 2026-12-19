<?php

declare(strict_types=1);

namespace Finishing\Catalog\Exceptions;

use Finishing\Core\Data\PublishCheckResult;
use RuntimeException;

/**
 * The gate said no.
 *
 * It carries the failed checks rather than a sentence, so the admin can show
 * the editor each one with what it measured, and a test can assert on which
 * rule stopped the page rather than on wording.
 */
final class LandingPageNotReady extends RuntimeException
{
    /**
     * @param  list<PublishCheckResult>  $failures
     */
    public function __construct(
        public readonly array $failures,
    ) {
        parent::__construct(
            'Landing page is not ready to publish: '
            .implode(', ', array_map(static fn (PublishCheckResult $r): string => $r->key, $failures)),
        );
    }

    /**
     * @param  list<PublishCheckResult>  $results
     */
    public static function from(array $results): self
    {
        return new self(array_values(array_filter(
            $results,
            static fn (PublishCheckResult $result): bool => ! $result->passed,
        )));
    }

    /**
     * @return list<string>
     */
    public function failedKeys(): array
    {
        return array_map(static fn (PublishCheckResult $r): string => $r->key, $this->failures);
    }
}
