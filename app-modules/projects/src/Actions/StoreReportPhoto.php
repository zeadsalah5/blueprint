<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use finfo;
use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\FileScanner;
use Finishing\Identity\Models\User;
use Finishing\Projects\Exceptions\SubmissionRefused;
use Finishing\Projects\Models\DailyReport;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\ReportPhoto;
use Finishing\Projects\Models\SiteIssue;
use Finishing\Projects\Support\PhotoFiles;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Keeps a photo that belongs to a report or to a problem. */
final class StoreReportPhoto implements Action
{
    /** The phone shrinks to 1600. Anything far larger did not come from the app, and could exhaust the memory. */
    private const int MOST_PIXELS = 2_000;

    public function __construct(private readonly FileScanner $scanner) {}

    /** @param string $parent The phone's id for the report or the problem. */
    public function handle(Project $project, User $user, string $clientId, string $parent, int $position, string $path): ReportPhoto
    {
        $report = DailyReport::query()->where('project_id', $project->id)->where('user_id', $user->id)->where('client_id', $parent)->first();
        $issue = $report === null ? SiteIssue::query()->where('project_id', $project->id)->where('user_id', $user->id)->where('client_id', $parent)->first() : null;

        if ($report === null && $issue === null) {
            throw SubmissionRefused::orphan();
        }

        [$width, $height] = $this->check($path);

        try {
            PhotoFiles::store($project->ulid, $clientId, $path);
        } catch (Throwable $failure) {
            report($failure);

            throw SubmissionRefused::unreadable();
        }

        return DB::transaction(static function () use ($project, $user, $clientId, $report, $issue, $width, $height, $position): ReportPhoto {
            $photo = ReportPhoto::query()->create([
                'client_id' => $clientId,
                'project_id' => $project->id,
                'daily_report_id' => $report?->id,
                'site_issue_id' => $issue?->id,
                'width' => $width,
                'height' => $height,
                'position' => $position,
            ]);

            ProjectLog::record($project, 'photo.added', 'صورة من الموقع', ['photo' => $photo->ulid], $user, isPublic: $report !== null);

            return $photo;
        });
    }

    /**
     * @return array{int, int}
     */
    private function check(string $path): array
    {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $size = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? @getimagesize($path) : false;

        if ($size === false || max($size[0], $size[1]) > self::MOST_PIXELS || ! $this->scanner->scan($path)->isSafeToKeep()) {
            throw SubmissionRefused::unreadable();
        }

        return [$size[0], $size[1]];
    }
}
