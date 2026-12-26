<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Finishing\Projects\Models\Project;

/**
 * What a project's customer owes, in piasters. The only place that adds it up:
 * the portal, the panel and the papers all read this.
 *
 * Nothing here is stored, so it cannot drift from the rows.
 */
final readonly class ProjectBalance
{
    private function __construct(
        /** The contract and the approved extras. */
        public int $total,
        public int $paid,
        /** Asked for and not paid yet, late or not. */
        public int $due,
        /** The part of `due` whose day has passed. */
        public int $overdue,
    ) {}

    public static function of(Project $project): self
    {
        $requests = $project->paymentRequests()->standing()->with('payments')->get();

        return new self(
            total: (int) $project->paymentMilestones()->sum('amount'),
            paid: (int) $project->payments()->standing()->sum('amount'),
            due: (int) $requests->sum(static fn ($request): int => $request->outstanding()),
            overdue: (int) $requests->sum(static fn ($request): int => $request->isOverdue() ? $request->outstanding() : 0),
        );
    }

    public function remaining(): int
    {
        return $this->total - $this->paid;
    }
}
