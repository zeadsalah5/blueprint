<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One stage of the work.
 *
 * @property int $id
 * @property string $ulid
 * @property int $project_id
 * @property string $name
 * @property int $progress
 * @property int $sort
 * @property Carbon|null $planned_start
 * @property Carbon|null $planned_end
 * @property Carbon|null $started_on
 * @property Carbon|null $finished_on
 * @property Project $project
 */
class ProjectPhase extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['name', 'progress', 'sort', 'planned_start', 'planned_end', 'started_on', 'finished_on'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'planned_start' => 'date',
            'planned_end' => 'date',
            'started_on' => 'date',
            'finished_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany<PhaseTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(PhaseTask::class)->orderBy('sort');
    }
}
