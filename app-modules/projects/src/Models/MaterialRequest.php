<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\User;
use Finishing\Projects\Enums\MaterialStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Something the site is waiting for. For the company, not the customer.
 *
 * @property int $id
 * @property string $name
 * @property string $quantity
 * @property Carbon|null $needed_by
 * @property MaterialStatus $status
 * @property Carbon $requested_at
 * @property int $project_id
 * @property Project $project
 */
class MaterialRequest extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['client_id', 'project_id', 'user_id', 'name', 'quantity', 'needed_by', 'status', 'requested_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'needed_by' => 'date',
            'status' => MaterialStatus::class,
            'requested_at' => 'datetime',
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
}
