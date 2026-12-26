<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Finishing\Aftercare\Enums\VisitStatus;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property int $maintenance_request_id
 * @property int|null $standing_for
 * @property int $supervisor_id
 * @property VisitStatus $status
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string|null $instructions
 * @property string|null $client_id
 * @property string|null $note
 * @property bool|null $is_solved
 * @property Carbon|null $completed_at
 * @property MaintenanceRequest $request
 * @property User $supervisor
 */
class MaintenanceVisit extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['maintenance_request_id', 'standing_for', 'supervisor_id', 'status', 'starts_at', 'ends_at', 'instructions',
        'client_id', 'note', 'is_solved', 'completed_at', 'completed_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VisitStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_solved' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MaintenanceRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class, 'maintenance_request_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    /**
     * @return HasMany<MaintenancePhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(MaintenancePhoto::class)->orderBy('position');
    }
}
