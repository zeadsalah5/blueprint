<?php

declare(strict_types=1);

namespace Finishing\Core\Events;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Base class for every event a module publishes.
 *
 * Modules never import another module's models (CLAUDE.md); they listen for
 * these instead. Keeping a single base class means the activity log, the
 * sitemap rebuild and the notification dispatcher can all reason about "a
 * domain event happened" without knowing the concrete class.
 */
abstract class DomainEvent
{
    use Dispatchable;
    use SerializesModels;

    public readonly CarbonImmutable $occurredAt;

    public function __construct()
    {
        $this->occurredAt = CarbonImmutable::now();
    }

    /**
     * Stable dot-notation name used in logs and webhooks, e.g. "lead.status_changed".
     * Rename with care: it is part of the integration surface.
     */
    abstract public function name(): string;

    /**
     * Serialisable detail for the activity log and outbound notifications.
     * Must not contain secrets or full model state.
     *
     * @return array<string, mixed>
     */
    abstract public function payload(): array;
}
