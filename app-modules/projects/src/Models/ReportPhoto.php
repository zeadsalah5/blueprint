<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A photo from the site. The file is private and named after `client_id`.
 *
 * @property int $id
 * @property string $ulid
 * @property string $client_id
 * @property int $project_id
 * @property int|null $daily_report_id
 * @property int|null $site_issue_id
 * @property int $width
 * @property int $height
 * @property int $position
 * @property Carbon|null $hidden_at
 * @property Carbon $created_at
 * @property Project $project
 */
class ReportPhoto extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['client_id', 'project_id', 'daily_report_id', 'site_issue_id', 'width', 'height', 'position', 'hidden_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hidden_at' => 'datetime',
        ];
    }

    public function isForCustomer(): bool
    {
        return $this->daily_report_id !== null && $this->hidden_at === null;
    }

    public function url(int $size): string
    {
        return route('project-photo', ['photo' => $this->ulid, 'size' => $size]);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<DailyReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }
}
