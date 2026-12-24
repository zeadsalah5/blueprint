<?php

declare(strict_types=1);

namespace Finishing\Projects\Field;

use Finishing\Projects\Contracts\FieldHandler;
use Finishing\Projects\Enums\SubmissionKind;

/** Which handler records which kind of submission. */
final class FieldHandlers
{
    /** @var array<string, class-string<FieldHandler>> */
    private array $handlers = [];

    /**
     * @param  class-string<FieldHandler>  $handler
     */
    public function register(SubmissionKind $kind, string $handler): void
    {
        $this->handlers[$kind->value] = $handler;
    }

    public function for(SubmissionKind $kind): ?FieldHandler
    {
        return isset($this->handlers[$kind->value]) ? app($this->handlers[$kind->value]) : null;
    }
}
