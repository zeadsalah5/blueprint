<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A problem on site. For the company, not the customer.
 *
 * @property int $id
 * @property string $client_id
 * @property int $project_id
 * @property string $title
 * @property string|null $details
 * @property Carbon $reported_at
 * @property Carbon|null $resolved_at
 * @property Project $project
 */
class SiteIssue extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['client_id', 'project_id', 'user_id', 'title', 'details', 'reported_at', 'resolved_at', 'resolved_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'resolved_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ReportPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class)->orderBy('position');
    }
}
