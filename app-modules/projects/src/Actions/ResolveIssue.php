<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Models\SiteIssue;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Closes a problem, or opens it again. */
final class ResolveIssue implements Action
{
    public function handle(SiteIssue $issue, bool $resolved, ?int $userId = null): void
    {
        DB::transaction(static function () use ($issue, $resolved, $userId): void {
            $issue->update(['resolved_at' => $resolved ? now() : null, 'resolved_by' => $resolved ? $userId : null]);
            ProjectLog::record($issue->project, $resolved ? 'issue.resolved' : 'issue.reopened', $resolved ? 'حل مشكلة' : 'إعادة فتح مشكلة', ['issue' => $issue->title], isPublic: false);
        });
    }
}
